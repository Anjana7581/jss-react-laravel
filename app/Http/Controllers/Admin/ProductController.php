<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with([
            'category',
            'subCategory',
            'brand',
            'variants',
        ])
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%")
            ))
            ->when(
                $request->category_id,
                fn ($q, $id) => $q->where('category_id', $id)
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pages.admin.products.index', [
            'title' => 'Products',
            'products' => $products,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('pages.admin.products.form', $this->formData(
            new Product([
                'is_active' => true,
                'stock' => 0,
                'unit' => 'pcs',
                'sku' => $this->generateUniqueSku('PRD', 'products'),
            ]),
            'Add Product'
        ));
    }

    public function store(Request $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->validated($request));

            $this->saveVariants($request, $product);

            return $product;
        });

        $this->notifyLowStock($product, null);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product created.');
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'subCategory',
            'brand',
            'reviews.user',
            'variants',
        ]);

        $stockCount = (int) $product->stock;

        $soldCount = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereIn('orders.status', ['delivered', 'completed'])
            ->sum('order_items.qty');

        $returnedCount = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereIn('orders.status', [
                'returned',
                'refunded',
                'cancelled',
            ])
            ->sum('order_items.qty');

        $variantOrdered = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereNotNull('order_items.variant_id')
            ->where('orders.status', '!=', 'cancelled')
            ->groupBy('order_items.variant_id')
            ->selectRaw(
                'order_items.variant_id as variant_id, SUM(order_items.qty) as qty'
            )
            ->pluck('qty', 'variant_id');

        $reviews = $product->reviews()->with('user')->latest()->get();

        $avgRating = $reviews->avg('rating') ?? 0;

        return view('pages.admin.products.show', [
            'title' => 'Product Details',
            'product' => $product,
            'stockCount' => $stockCount,
            'soldCount' => (int) $soldCount,
            'returnedCount' => (int) $returnedCount,
            'variantOrdered' => $variantOrdered,
            'reviews' => $reviews,
            'avgRating' => round($avgRating, 1),
        ]);
    }

    public function edit(Product $product)
    {
        $product->loadMissing('variants');

        return view(
            'pages.admin.products.form',
            $this->formData($product, 'Edit Product')
        );
    }

    public function update(Request $request, Product $product)
    {
        $oldStock = (int) $product->stock;

        DB::transaction(function () use ($request, $product) {
            $product->update($this->validated($request, $product));

            $this->saveVariants($request, $product);
        });

        $this->notifyLowStock($product, $oldStock);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated.');
    }

    public function deleteGalleryImage(Product $product, Request $request)
    {
        $request->validate([
            'path' => ['required', 'string'],
        ]);

        $gallery = $product->gallery ?? [];
        $path = $request->input('path');

        if (!in_array($path, $gallery, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Gallery image not found.',
            ], 404);
        }

        Storage::disk('public')->delete($path);

        $gallery = array_values(array_diff($gallery, [$path]));

        $product->update([
            'gallery' => $gallery ?: null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Gallery image deleted successfully.',
        ]);
    }

    public function destroy(Product $product)
    {
        $product->loadMissing('variants');

        foreach ($product->variants as $variant) {
            if ($variant->image) {
                Storage::disk('public')->delete($variant->image);
            }
        }

        foreach (
            array_filter([
                $product->image,
                ...($product->gallery ?? []),
            ]) as $path
        ) {
            Storage::disk('public')->delete($path);
        }

        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    private function notifyLowStock(
        Product $product,
        ?int $oldStock
    ): void {
        $newStock = (int) $product->fresh()->stock;

        if ($newStock > 5) {
            return;
        }

        if ($oldStock !== null && $oldStock <= 5) {
            return;
        }

        $alreadySent = AdminNotification::where('type', 'low_stock')
            ->where('link', '/admin/products/' . $product->id)
            ->whereDate('created_at', today())
            ->exists();

        if ($alreadySent) {
            return;
        }

        if ($newStock === 0) {
            AdminNotification::notifyAdmin(
                'low_stock',
                'Out of Stock — ' . $product->name,
                'Stock is 0. Please restock.',
                '/admin/products/' . $product->id
            );
        } else {
            AdminNotification::notifyAdmin(
                'low_stock',
                'Low Stock — ' . $product->name,
                'Only ' . $newStock . ' left in stock.',
                '/admin/products/' . $product->id
            );
        }
    }

    private function formData(Product $product, string $title): array
    {
        return [
            'title' => $title,
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'subCategories' => SubCategory::orderBy('name')
                ->get(['id', 'name', 'category_id']),
        ];
    }

    /**
     * Save product variants.
     *
     * Each variant can have:
     * - Name
     * - SKU
     * - Price
     * - Sale price
     * - Attributes
     * - Stock
     * - Image
     *
     * Existing variants retain their IDs and images.
     */
    private function saveVariants(
        Request $request,
        Product $product
    ): void {
        $inputRows = $request->input('variants', []);

        $rows = collect($inputRows)
            ->map(function ($row, $idx) {
                $attributes = collect($row['attributes'] ?? [])
                    ->mapWithKeys(function ($attribute, $key) {
                        // The admin form submits each attribute as {key, value}.
                        if (is_array($attribute)) {
                            $attributeKey = trim((string) ($attribute['key'] ?? ''));
                            $attributeValue = trim((string) ($attribute['value'] ?? ''));
                        } else {
                            // Backward compatibility with older associative data.
                            $attributeKey = trim((string) $key);
                            $attributeValue = trim((string) $attribute);
                        }

                        if ($attributeKey === '' || $attributeValue === '') {
                            return [];
                        }

                        return [$attributeKey => $attributeValue];
                    })
                    ->all();

                $name = trim((string) ($row['name'] ?? ''));

                if ($name === '' && !empty($attributes)) {
                    $name = collect($attributes)
                        ->map(fn ($value, $key) => $key . ': ' . $value)
                        ->implode(' / ');
                }

                return [
                    'idx' => $idx,
                    'id' => $row['id'] ?? null,
                    'name' => $name,
                    'sku' => trim((string) ($row['sku'] ?? '')) ?: null,
                    'price' => $row['price'] ?? null,
                    'sale_price' => $row['sale_price'] ?? null,
                    'stock' => (int) ($row['stock'] ?? 0),
                    'description' => trim((string) ($row['description'] ?? '')) ?: null,
                    'specifications' => collect($row['specifications'] ?? [])
                        ->map(fn ($spec) => [
                            'label' => trim((string) ($spec['label'] ?? '')),
                            'value' => trim((string) ($spec['value'] ?? '')),
                        ])
                        ->filter(fn ($spec) => $spec['label'] !== '' && $spec['value'] !== '')
                        ->values()
                        ->all() ?: null,
                    'attributes' => $attributes,
                ];
            })
            ->filter(fn ($row) => $row['name'] !== '')
            ->values();

        $files = (array) $request->file('variant_images', []);

        $removeImageIds = collect(
            (array) $request->input('remove_variant_image', [])
        )
            ->map(fn ($v) => (int) $v)
            ->all();

        if ($rows->isEmpty()) {
            foreach ($product->variants()->get() as $old) {
                if ($old->image) {
                    Storage::disk('public')->delete($old->image);
                }

                $old->delete();
            }

            return;
        }

        $keepIds = [];

        foreach ($rows as $i => $row) {
            $variant = null;

            if (!empty($row['id'])) {
                $variant = $product->variants()
                    ->where('id', $row['id'])
                    ->first();

                if (!$variant) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'variants' => 'An invalid product variant was submitted.',
                    ]);
                }
            }

            $variantSku = $row['sku'] ?: ($variant?->sku ?: $this->generateUniqueSku('VAR', 'product_variants'));

            $data = [
                'name' => $row['name'],
                'sku' => $variantSku,
                'price' => $row['price'] !== '' ? $row['price'] : null,
                'sale_price' => $row['sale_price'] !== ''
                    ? $row['sale_price']
                    : null,
                'attributes' => $row['attributes'] ?: null,
                'description' => $row['description'],
                'specifications' => $row['specifications'],
                'stock' => max(0, $row['stock']),
                'sort_order' => $i,
            ];

            if (!empty($files[$row['idx']])) {
                if ($variant?->image) {
                    Storage::disk('public')->delete($variant->image);
                }

                $data['image'] = $files[$row['idx']]
                    ->store('products/variants', 'public');
            }

            if (
                $variant &&
                in_array((int) $variant->id, $removeImageIds, true)
            ) {
                if ($variant->image) {
                    Storage::disk('public')->delete($variant->image);
                }

                $data['image'] = null;
            }

            if ($variant) {
                $variant->update($data);
            } else {
                $variant = $product->variants()->create($data);
            }

            $keepIds[] = $variant->id;
        }

        foreach (
            $product->variants()
                ->whereNotIn('id', $keepIds)
                ->get() as $old
        ) {
            if ($old->image) {
                Storage::disk('public')->delete($old->image);
            }

            $old->delete();
        }

        // Keep the parent product's stock independent: it is the default
        // purchasable option. Additional options keep their own variant stock.
    }

    private function generateUniqueSku(string $prefix, string $table): string
    {
        do {
            $sku = $prefix . '-' . strtoupper(Str::random(8));
        } while (DB::table($table)->where('sku', $sku)->exists());

        return $sku;
    }

    private function validated(
        Request $request,
        ?Product $product = null
    ): array {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'exists:categories,id',
            ],

            'sub_category_id' => [
                'nullable',
                Rule::exists('sub_categories', 'id')
                    ->where('category_id', $request->category_id),
            ],

            'brand_id' => [
                'nullable',
                'exists:brands,id',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product?->id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'sale_price' => [
                'nullable',
                'numeric',
                'min:0',
                'lt:price',
            ],

            'stock' => [
                'required',
                'integer',
                'min:0',
            ],

            'unit' => [
                'required',
                Rule::in(array_keys(Product::UNITS)),
            ],

            'warranty' => [
                'nullable',
                'string',
                'max:100',
            ],

            'badge' => [
                'nullable',
                'string',
                'max:30',
            ],

            'colors' => [
                'nullable',
                'array',
                'max:20',
            ],

            'colors.*' => [
                'string',
                'max:40',
            ],

            'specs' => [
                'nullable',
                'array',
                'max:30',
            ],

            'specs.*.label' => [
                'nullable',
                'string',
                'max:60',
            ],

            'specs.*.value' => [
                'nullable',
                'string',
                'max:255',
            ],

            'image' => [
                'nullable',
                'image',
                'max:2048',
            ],

            'gallery' => [
                'nullable',
                'array',
                'max:8',
            ],

            'gallery.*' => [
                'image',
                'max:2048',
            ],

            'remove_gallery' => [
                'nullable',
                'array',
            ],

            'remove_gallery.*' => [
                'string',
            ],

            // Flexible product variants.
            'variants' => [
                'nullable',
                'array',
                'max:50',
            ],

            'variants.*.id' => [
                'nullable',
                'integer',
            ],

            'variants.*.name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'variants.*.description' => [
                'nullable',
                'string',
            ],

            'variants.*.specifications' => [
                'nullable',
                'array',
                'max:30',
            ],

            'variants.*.specifications.*.label' => [
                'nullable',
                'string',
                'max:60',
            ],

            'variants.*.specifications.*.value' => [
                'nullable',
                'string',
                'max:255',
            ],

            'variants.*.sku' => [
                'nullable',
                'string',
                'max:100',
            ],

            'variants.*.price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'variants.*.sale_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'variants.*.stock' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'variants.*.attributes' => [
                'nullable',
                'array',
                'max:20',
            ],

            'variants.*.attributes.*.key' => [
                'nullable',
                'string',
                'max:60',
            ],

            'variants.*.attributes.*.value' => [
                'nullable',
                'string',
                'max:255',
            ],

            'variant_images' => [
                'nullable',
                'array',
                'max:50',
            ],

            'variant_images.*' => [
                'nullable',
                'image',
                'max:2048',
            ],

            'remove_variant_image' => [
                'nullable',
                'array',
            ],

            'remove_variant_image.*' => [
                'nullable',
                'integer',
            ],
        ]);

        // Validate variant sale price against its own regular price.
        foreach ($request->input('variants', []) as $index => $row) {
            $price = $row['price'] ?? null;
            $salePrice = $row['sale_price'] ?? null;

            if (
                $salePrice !== null &&
                $salePrice !== '' &&
                $price !== null &&
                $price !== '' &&
                (float) $salePrice >= (float) $price
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "variants.$index.sale_price" =>
                        'Variant sale price must be less than its regular price.',
                ]);
            }
        }

        // Validate unique variant SKU.
        foreach ($request->input('variants', []) as $index => $row) {
            $sku = trim((string) ($row['sku'] ?? ''));

            if ($sku === '') {
                continue;
            }

            $query = ProductVariant::where('sku', $sku);

            if (!empty($row['id'])) {
                $query->where('id', '!=', $row['id']);
            }

            if ($query->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "variants.$index.sku" =>
                        'This variant SKU is already being used.',
                ]);
            }
        }

        $data = Arr::except($validated, [
            'image',
            'colors',
            'specs',
            'gallery',
            'remove_gallery',
            'variants',
            'variant_images',
            'remove_variant_image',
        ]);

        $data['sku'] = trim((string) ($data['sku'] ?? ''));
        if ($data['sku'] === '') {
            $data['sku'] = $product?->sku ?: $this->generateUniqueSku('PRD', 'products');
        }

        $data['slug'] = Product::makeSlug(
            $data['name'],
            $product?->id
        );

        $data['is_active'] = $request->boolean('is_active');

        // Preserve existing product colours.
        $colors = collect($request->input('colors', []))
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $data['colors'] = $colors ?: null;

        // Preserve existing product specifications.
        $specs = collect($request->input('specs', []))
            ->map(fn ($row) => [
                'label' => trim((string) ($row['label'] ?? '')),
                'value' => trim((string) ($row['value'] ?? '')),
            ])
            ->filter(fn ($row) =>
                $row['label'] !== '' && $row['value'] !== ''
            )
            ->values()
            ->all();

        $data['specifications'] = $specs ?: null;

        // Main product image.
        if ($request->hasFile('image')) {
            if ($product?->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $request->file('image')
                ->store('products', 'public');
        }

        // Product gallery.
        $gallery = $product?->gallery ?? [];

        foreach ((array) $request->input('remove_gallery', []) as $path) {
            if (in_array($path, $gallery, true)) {
                Storage::disk('public')->delete($path);

                $gallery = array_values(
                    array_diff($gallery, [$path])
                );
            }
        }

        foreach ((array) $request->file('gallery', []) as $file) {
            $gallery[] = $file->store(
                'products/gallery',
                'public'
            );
        }

        $data['gallery'] = $gallery ?: null;

        return $data;
    }
}
