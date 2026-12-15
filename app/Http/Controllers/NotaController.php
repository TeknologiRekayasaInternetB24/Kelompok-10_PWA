<?php

namespace App\Http\Controllers;

use App\Enums\OrderSource;
use App\Enums\OrderType;
use App\Enums\UploadStatus;
use App\Http\Requests\NotaReviewRequest;
use App\Http\Requests\NotaUploadRequest;
use App\Models\Product;
use App\Models\Upload;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\OcrParserService;
use App\Services\OrderService;
use App\Services\ProcessOcrUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotaController extends Controller
{
    public function __construct(
        private readonly OcrParserService $parser,
        private readonly OrderService $orderService,
    ) {}

    public function index(): View
    {
        return view('nota.index');
    }

    /**
     * Simpan berkas nota lalu jalankan OCR secara langsung.
     */
    public function store(NotaUploadRequest $request): JsonResponse|RedirectResponse
    {
        $berkas = $request->file('berkas');
        $path = $berkas->store('nota', 'local');

        $upload = Upload::query()->create([
            'original_name' => $berkas->getClientOriginalName(),
            'file_path' => $path,
            'mime' => $berkas->getMimeType() ?: 'application/octet-stream',
            'status' => UploadStatus::Pending,
        ]);

        ProcessOcrUpload::dispatchSync($upload);
        $upload->refresh();

        $pesan = $upload->status === UploadStatus::Done
            ? 'Nota berhasil dibaca. Periksa hasilnya sebelum menyimpan order.'
            : 'Nota gagal dibaca. Anda masih dapat mengisi baris menu secara manual.';

        if ($request->expectsJson()) {
            return response()->json([
                'review_url' => route('nota.review', $upload),
                'status' => $upload->status->value,
                'jumlah_baris' => count($upload->hasil_json['rows'] ?? []),
                'error' => $upload->error,
                'pesan' => $pesan,
            ]);
        }

        return redirect()
            ->route('nota.review', $upload)
            ->with($upload->status === UploadStatus::Done ? 'sukses' : 'error', $pesan);
    }

    /**
     * Buat contoh nota tanpa berkas asli agar halaman review dapat dicoba.
     */
    public function contoh(): JsonResponse
    {
        $teks = FakeOcrEngine::contohTeks();
        $hasil = $this->parser->parse($teks);

        $upload = Upload::query()->create([
            'original_name' => 'nota-contoh.jpg',
            'file_path' => 'nota/contoh.txt',
            'mime' => 'image/jpeg',
            'status' => UploadStatus::Done,
            'raw_text' => $teks,
            'hasil_json' => [
                'tanggal' => $hasil['tanggal'],
                'rows' => $hasil['rows'],
                'sumber' => 'rule',
            ],
            'confidence' => $hasil['confidence'],
        ]);

        return response()->json([
            'review_url' => route('nota.review', $upload),
            'status' => UploadStatus::Done->value,
            'jumlah_baris' => count($hasil['rows']),
            'pesan' => 'Contoh nota berhasil dimuat. Periksa hasilnya sebelum menyimpan order.',
        ]);
    }

    public function review(?Upload $upload = null): View
    {
        if (! $upload instanceof Upload) {
            $upload = new Upload([
                'original_name' => 'nota-contoh.jpg',
                'file_path' => 'nota/contoh.txt',
                'mime' => 'image/jpeg',
                'status' => UploadStatus::Done,
                'hasil_json' => ['tanggal' => today()->toDateString(), 'rows' => []],
            ]);
        }

        $hasil = $upload->hasil_json ?? [];
        $berkasUrl = $upload->exists && Storage::disk('local')->exists($upload->file_path)
            ? route('nota.berkas', $upload)
            : null;

        return view('nota.review', [
            'upload' => $upload,
            'rows' => $hasil['rows'] ?? [],
            'tanggalOrder' => $hasil['tanggal'] ?? today()->toDateString(),
            'pelangganOrder' => $hasil['pelanggan'] ?? '',
            'sumber' => $hasil['sumber'] ?? 'rule',
            'products' => Product::query()->orderBy('nama')->get(),
            'orderTypes' => OrderType::options(),
            'uploadError' => $upload->error,
            'berkasUrl' => $berkasUrl,
            'previewUrl' => $berkasUrl !== null && $upload->mime !== 'application/pdf' ? $berkasUrl : null,
        ]);
    }

    /**
     * Tampilkan berkas nota asli untuk pratinjau di halaman review.
     */
    public function berkas(Upload $upload): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($upload->file_path), 404);

        return Storage::disk('local')->response($upload->file_path);
    }

    /**
     * Simpan hasil review menjadi order memakai OrderService yang sama dengan
     * input manual. Harga selalu diambil dari tabel products.
     */
    public function simpan(NotaReviewRequest $request, Upload $upload): RedirectResponse
    {
        if ($upload->order()->exists()) {
            return back()->with('error', 'Nota ini sudah pernah disimpan menjadi order.');
        }

        $items = [];
        $alias = [];

        foreach ($request->validated('items') as $index => $item) {
            $cocok = $this->parser->cocokkanProduk($item['name']);
            $product = $cocok['product'];

            if ($product === null) {
                throw ValidationException::withMessages([
                    "items.$index.name" => sprintf(
                        'Menu "%s" tidak cocok dengan produk mana pun. Pilih nama produk dari daftar.',
                        $item['name'],
                    ),
                ]);
            }

            $items[] = [
                'product_id' => $product->getKey(),
                'qty' => (int) $item['qty'],
            ];

            $namaOcr = trim((string) ($item['ocr_name'] ?? ''));

            if ($namaOcr !== '') {
                $alias[] = ['nama' => $namaOcr, 'product' => $product];
            }
        }

        $order = DB::transaction(function () use ($request, $upload, $items, $alias) {
            $order = $this->orderService->buat([
                'tanggal' => $request->validated('tanggal'),
                'tipe' => $request->validated('tipe'),
                'pelanggan' => $request->validated('pelanggan'),
                'metode_bayar' => $request->validated('metode_bayar'),
                'items' => $items,
            ], OrderSource::Ocr, $upload->getKey());

            foreach ($alias as $item) {
                $this->parser->simpanAlias($item['nama'], $item['product']);
            }

            return $order;
        });

        return redirect()
            ->route('orders.index')
            ->with('sukses', sprintf(
                'Nota berhasil disimpan menjadi order %s senilai Rp%s.',
                $order->kode,
                number_format((int) $order->total, 0, ',', '.'),
            ));
    }
}
