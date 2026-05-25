<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_uses_validation_and_returns_product_resource(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Desk Lamp',
            'description' => 'Warm light for a desk.',
            'price' => 4999,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Desk Lamp')
            ->assertJsonPath('data.description', 'Warm light for a desk.')
            ->assertJsonPath('data.price', 4999)
            ->assertJsonPath('data.image_url', null)
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.image_path');

        $this->assertDatabaseHas('products', ['name' => 'Desk Lamp']);
    }

    public function test_store_validation_returns_field_errors(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => '',
            'price' => 'invalid',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price'])
            ->assertJsonPath('errors.name.0', 'Product name is required.')
            ->assertJsonPath('errors.price.0', 'Product price must be a valid number.');
    }

    public function test_update_uses_validation_and_returns_product_resource(): void
    {
        $product = Product::factory()->create([
            'name' => 'Old Lamp',
            'price' => 1000,
        ]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'name' => 'New Lamp',
            'price' => 1550,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'New Lamp')
            ->assertJsonPath('data.price', 1550)
            ->assertJsonMissingPath('data.updated_at');
    }

    public function test_upload_image_stores_file_and_returns_public_url(): void
    {
        Storage::fake('public');

        $product = Product::factory()->create();
        $image = UploadedFile::fake()->image('product.png');

        $response = $this->postJson("/api/products/{$product->id}/image", [
            'image' => $image,
        ]);

        $product->refresh();

        $response
            ->assertOk()
            ->assertJsonPath('data.image_url', Storage::disk('public')->url($product->image_path));

        $this->assertIsString($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }
}
