<?php

namespace Database\Factories;

use App\Enums\UploadStatus;
use App\Models\Upload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Upload>
 */
class UploadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'original_name' => 'nota-'.fake()->word().'.jpg',
            'file_path' => 'uploads/'.fake()->uuid().'.jpg',
            'mime' => 'image/jpeg',
            'status' => UploadStatus::Pending,
            'raw_text' => null,
            'hasil_json' => null,
            'confidence' => null,
            'error' => null,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UploadStatus::Done,
            'raw_text' => 'Bebek Goreng x2',
            'hasil_json' => [
                'tanggal' => now()->toDateString(),
                'baris' => [],
            ],
            'confidence' => 96.5,
        ]);
    }

    public function gagal(string $pesan = 'Tesseract tidak tersedia.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UploadStatus::Failed,
            'error' => $pesan,
        ]);
    }
}
