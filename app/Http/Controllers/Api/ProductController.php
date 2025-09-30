<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk dengan paginasi.
     * GET /api/products
     */
    public function index()
    {
        // Mengambil semua produk dengan paginasi, 10 item per halaman
        $products = Product::latest()->paginate(10);
        return response()->json($products);
    }

    /**
     * Menyimpan produk baru ke dalam database.
     * POST /api/products
     */
    public function store(Request $request)
    {
        try {
            // Validasi input dari request
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'stock' => 'required|integer|min:0',
            ]);

            // Buat produk baru
            $product = Product::create($validatedData);

            // Kembalikan response sukses dengan data produk yang baru dibuat
            return response()->json([
                'message' => 'Product created successfully',
                'data' => $product
            ], 201); // 201 Created

        } catch (ValidationException $e) {
            // Tangani error validasi dan kembalikan response JSON
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422); // 422 Unprocessable Entity
        }
    }

    /**
     * Menampilkan detail satu produk spesifik.
     * GET /api/products/{product}
     *
     * @param  \App\Models\Product  $product
     */
    public function show(Product $product)
    {
        // Laravel akan otomatis mencari produk berdasarkan ID (Route-Model Binding)
        // Jika tidak ditemukan, akan otomatis mengembalikan response 404 Not Found.
        return response()->json($product);
    }

    /**
     * Mengupdate data produk yang sudah ada.
     * PUT/PATCH /api/products/{product}
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Product  $product
     */
    public function update(Request $request, Product $product)
    {
        try {
            // Validasi input, beberapa aturan diubah (misal: 'sometimes' agar tidak wajib diisi semua)
            $validatedData = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'description' => 'sometimes|nullable|string',
                'price' => 'sometimes|required|numeric|min:0',
                'stock' => 'sometimes|required|integer|min:0',
            ]);

            // Update produk
            $product->update($validatedData);

            // Kembalikan response sukses dengan data produk yang telah diupdate
            return response()->json([
                'message' => 'Product updated successfully',
                'data' => $product
            ]);

        } catch (ValidationException $e) {
            // Tangani error validasi
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Menghapus produk dari database.
     * DELETE /api/products/{product}
     *
     * @param  \App\Models\Product  $product
     */
    public function destroy(Product $product)
    {
        // Hapus produk
        $product->delete();

        // Kembalikan response sukses tanpa konten
        return response()->json([
            'message' => 'Product deleted successfully'
        ]); // Atau bisa juga ->json(null, 204)
    }
}
