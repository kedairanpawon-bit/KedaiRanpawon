<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    public function index(Request $request): View
    {
        $categoryId = $request->query('category_id');
        $availability = $request->query('availability');
        $search = $request->query('search');

        $query = Product::with(['category', 'variants', 'options'])->latest();

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($availability) {
            $query->where('availability', $availability);
        }
        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'availability' => ['required', 'in:available,sold_out,inactive'],
            'image' => ['nullable', 'image', 'max:2048'],
            'variants' => ['nullable', 'array'],
            'variants.*.name' => ['required_with:variants', 'string', 'max:50'],
            'variants.*.additional_price' => ['required_with:variants', 'numeric', 'min:0'],
            'options' => ['nullable', 'array'],
            'options.*.name' => ['required_with:options', 'string', 'max:50'],
            'options.*.price' => ['required_with:options', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('products', 'public');
            }

            $hasSize = $request->boolean('has_size', true);
            $hasTemperature = $request->boolean('has_temperature', true);
            $hasSugar = $request->boolean('has_sugar', true);
            $hasOptions = $request->boolean('has_options', true);

            $temperatures = null;
            if ($request->filled('temperatures')) {
                $temperatures = array_values(array_filter(array_map('trim', explode("\n", $request->input('temperatures')))));
            }

            $sugarLevels = null;
            if ($request->filled('sugar_levels')) {
                $sugarLevels = array_values(array_filter(array_map('trim', explode("\n", $request->input('sugar_levels')))));
            }

            $product = Product::create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
                'description' => $validated['description'] ?? null,
                'image' => $imagePath,
                'base_price' => $validated['base_price'],
                'availability' => $validated['availability'],
                'has_size' => $hasSize,
                'has_temperature' => $hasTemperature,
                'has_sugar' => $hasSugar,
                'has_options' => $hasOptions,
                'temperatures' => $temperatures,
                'sugar_levels' => $sugarLevels,
            ]);

            if ($hasSize && !empty($validated['variants'])) {
                foreach ($validated['variants'] as $v) {
                    if (!empty($v['name'])) {
                        ProductVariant::create([
                            'product_id' => $product->id,
                            'name' => $v['name'],
                            'additional_price' => $v['additional_price'] ?? 0,
                            'is_available' => true,
                        ]);
                    }
                }
            }

            if ($hasOptions && !empty($validated['options'])) {
                foreach ($validated['options'] as $o) {
                    if (!empty($o['name'])) {
                        ProductOption::create([
                            'product_id' => $product->id,
                            'name' => $o['name'],
                            'price' => $o['price'] ?? 0,
                            'is_available' => true,
                        ]);
                    }
                }
            }

            AuditLog::record(
                actionType: 'product_created',
                summary: "Admin " . Auth::user()->name . " menambahkan produk baru: {$product->name}",
                referenceType: 'Product',
                referenceId: $product->id,
                userId: Auth::id()
            );
        });

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $product = Product::with(['variants', 'options'])->findOrFail($id);
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'availability' => ['required', 'in:available,sold_out,inactive'],
            'image' => ['nullable', 'image', 'max:2048'],
            'variants' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($request, $product, $validated) {
            $imagePath = $product->image;
            if ($request->hasFile('image')) {
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image')->store('products', 'public');
            }

            $hasSize = $request->boolean('has_size', true);
            $hasTemperature = $request->boolean('has_temperature', true);
            $hasSugar = $request->boolean('has_sugar', true);
            $hasOptions = $request->boolean('has_options', true);

            $temperatures = null;
            if ($request->filled('temperatures')) {
                $temperatures = array_values(array_filter(array_map('trim', explode("\n", $request->input('temperatures')))));
            }

            $sugarLevels = null;
            if ($request->filled('sugar_levels')) {
                $sugarLevels = array_values(array_filter(array_map('trim', explode("\n", $request->input('sugar_levels')))));
            }

            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image' => $imagePath,
                'base_price' => $validated['base_price'],
                'availability' => $validated['availability'],
                'has_size' => $hasSize,
                'has_temperature' => $hasTemperature,
                'has_sugar' => $hasSugar,
                'has_options' => $hasOptions,
                'temperatures' => $temperatures,
                'sugar_levels' => $sugarLevels,
            ]);

            // Sync variants
            $product->variants()->delete();
            if (!empty($request->input('variants'))) {
                foreach ($request->input('variants') as $v) {
                    if (!empty($v['name'])) {
                        ProductVariant::create([
                            'product_id' => $product->id,
                            'name' => $v['name'],
                            'additional_price' => $v['additional_price'] ?? 0,
                            'is_available' => isset($v['is_available']) ? (bool)$v['is_available'] : true,
                        ]);
                    }
                }
            }

            // Sync options
            $product->options()->delete();
            if (!empty($request->input('options'))) {
                foreach ($request->input('options') as $o) {
                    if (!empty($o['name'])) {
                        ProductOption::create([
                            'product_id' => $product->id,
                            'name' => $o['name'],
                            'price' => $o['price'] ?? 0,
                            'is_available' => isset($o['is_available']) ? (bool)$o['is_available'] : true,
                        ]);
                    }
                }
            }

            AuditLog::record(
                actionType: 'product_updated',
                summary: "Admin " . Auth::user()->name . " memperbarui data produk: {$product->name}",
                referenceType: 'Product',
                referenceId: $product->id,
                userId: Auth::id()
            );
        });

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * Quick toggle availability status
     */
    public function toggleAvailability(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $status = $request->validate(['availability' => 'required|in:available,sold_out,inactive'])['availability'];

        $product->update(['availability' => $status]);

        AuditLog::record(
            actionType: 'product_availability_changed',
            summary: "Admin " . Auth::user()->name . " mengubah status ketersediaan '{$product->name}' menjadi '{$status}'",
            referenceType: 'Product',
            referenceId: $product->id,
            userId: Auth::id()
        );

        return back()->with('success', "Status produk '{$product->name}' diubah menjadi '{$status}'.");
    }

    /**
     * Safe deactivate / delete
     */
    public function destroy(int $id): RedirectResponse
    {
        $product = Product::withCount('orderItems')->findOrFail($id);

        if ($product->order_items_count > 0) {
            // Do not delete products referenced in orders, deactivate instead
            $product->update(['availability' => 'inactive']);
            return back()->with('info', "Produk '{$product->name}' memiliki riwayat transaksi, statusnya dinonaktifkan (inactive) agar data transaksi tetap utuh.");
        }

        $product->delete();
        return back()->with('success', "Produk berhasil dihapus permanen.");
    }
}
