
@extends('layouts.app')

@section('content')

@php
    $field = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90';

    $label = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';

    $heading = 'md:col-span-2 border-b border-gray-100 pb-2 pt-2 text-sm font-semibold text-gray-800 dark:border-white/5 dark:text-white/90';

    $help = 'mt-1 text-xs text-gray-400';

    $variantData = old('variants');

    if ($variantData === null && $product->exists) {
        $variantData = $product->variants->map(function ($v) {
            return [
                'id' => $v->id,
                'name' => $v->name,
                'sku' => $v->sku,
                'price' => $v->price,
                'sale_price' => $v->sale_price,
                'stock' => $v->stock,
                'description' => $v->description,
                'specifications' => collect($v->specifications ?? [])
                    ->map(fn ($value, $key) => is_array($value) ? [
                        'label' => $value['label'] ?? '',
                        'value' => $value['value'] ?? '',
                    ] : ['label' => $key, 'value' => $value])
                    ->values()->all(),
                'attributes' => collect($v->attributes ?? [])
                    ->map(fn ($value, $key) => [
                        'key' => $key,
                        'value' => $value,
                    ])->values()->all(),
                'image_url' => $v->image_url,
                'preview_url' => '',
                'remove_image' => false,
            ];
        })->values()->all();
    }

    $variantData = collect($variantData ?? [])
        ->map(function ($variant) {
            $variant['description'] = $variant['description'] ?? '';
            $variant['specifications'] = $variant['specifications'] ?? [];
            $variant['attributes'] = $variant['attributes'] ?? [];
            return $variant;
        })
        ->values()
        ->all();
@endphp

<x-common.page-breadcrumb :pageTitle="$product->exists ? 'Edit Product' : 'Add Product'" />

<x-admin.flash />

<x-common.component-card :title="$product->exists ? 'Edit Product' : 'Add Product'">

<form
    method="POST"
    enctype="multipart/form-data"
    action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"

    x-data="{
        categoryId: '{{ old('category_id', $product->category_id) }}',
        subCategoryId: '{{ old('sub_category_id', $product->sub_category_id) }}',
        subs: @js($subCategories),

        productSku: @js(old('sku', $product->sku ?? '')),

        get filtered() {
            return this.subs.filter(s =>
                String(s.category_id) === String(this.categoryId)
            );
        },

        makeSku(prefix) {
            return prefix + '-' +
                Math.random().toString(36).substring(2, 10).toUpperCase();
        },

        colors: @js(array_values(old('colors', $product->colors ?? []))),
        colorInput: '',

        addColor() {
            const value = this.colorInput.trim();

            if (value && !this.colors.includes(value)) {
                this.colors.push(value);
            }

            this.colorInput = '';
        },

        specs: @js(array_values(old('specs', $product->specifications ?? []))),

        variants: @js($variantData),

        addVariant() {
            this.variants.push({
                id: '',
                name: '',
                sku: this.makeSku('VAR'),
                price: '',
                sale_price: '',
                stock: 0,
                description: '',
                specifications: [],
                attributes: [],
                image_url: '',
                preview_url: '',
                remove_image: false
            });
        },

        addAttribute(variant) {
            variant.attributes.push({
                key: '',
                value: ''
            });
        },

        variantName(variant) {
            return variant.attributes
                .filter(a => a.key.trim() && a.value.trim())
                .map(a => a.key.trim() + ': ' + a.value.trim())
                .join(' / ');
        }
    }"
>
    @csrf

    @if($product->exists)
        @method('PUT')
    @endif

    <div class="grid gap-5 md:grid-cols-2">

        {{-- BASIC INFORMATION --}}

        <div class="{{ $heading }}">Basic information</div>

        <div>
            <label class="{{ $label }}">Product Name</label>
            <input
                type="text"
                name="name"
                value="{{ old('name', $product->name) }}"
                required
                maxlength="255"
                class="{{ $field }}"
            >
            @error('name')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="{{ $label }}">Product SKU</label>
            <input
                type="text"
                name="sku"
                x-model="productSku"
                maxlength="100"
                required
                class="{{ $field }}"
            >
            <p class="{{ $help }}">
                Generated automatically when this form opens. You can edit this SKU whenever needed.
            </p>
            @error('sku')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <x-admin.select
            name="category_id"
            label="Category"
            :options="$categories"
            :value="$product->category_id"
            required
            x-model="categoryId"
            x-on:change="subCategoryId = ''"
        />

        <x-admin.select
            name="sub_category_id"
            label="Sub Category"
            placeholder="None"
            x-model="subCategoryId"
        >
            <template x-for="s in filtered" :key="s.id">
                <option
                    :value="s.id"
                    x-text="s.name"
                    :selected="String(s.id) === String(subCategoryId)"
                ></option>
            </template>
        </x-admin.select>

        <x-admin.select
            name="brand_id"
            label="Brand"
            placeholder="None"
            :options="$brands"
            :value="$product->brand_id"
        />

        <x-admin.status :value="$product->is_active" />

        {{-- PARENT PRICE AND STOCK --}}

        <div class="{{ $heading }}">Default purchase option — shown first to customers</div>

        <div class="md:col-span-2 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800 dark:border-blue-900 dark:bg-blue-950/20 dark:text-blue-200">
            This is the main product customers can buy. Its SKU, regular price, sale price,
            image and stock belong to the default option. Customers can purchase it even
            when you add other options below.
        </div>

        <x-admin.input
            name="price"
            label="Default Price (₹)"
            type="number"
            step="0.01"
            min="0"
            :value="$product->price"
            required
        />

        <x-admin.input
            name="sale_price"
            label="Default Sale Price (₹)"
            type="number"
            step="0.01"
            min="0"
            :value="$product->sale_price"
        />

        <x-admin.input
            name="stock"
            label="Default Option Stock"
            type="number"
            min="0"
            :value="$product->stock"
            required
        />

        <x-admin.select
            name="unit"
            label="Unit"
            :options="\App\Models\Product::UNITS"
            :value="$product->unit ?: 'pcs'"
            required
        />

        {{-- PRODUCT DETAILS --}}

        <div class="{{ $heading }}">Product details</div>

        <x-admin.input
            name="warranty"
            label="Warranty"
            :value="$product->warranty"
            placeholder="e.g. 6 months"
        />

        <x-admin.input
            name="badge"
            label="Badge text"
            :value="$product->badge"
            placeholder="e.g. Restocked, Hot, Offer"
            maxlength="30"
        />

        {{-- PRODUCT COLOURS --}}

        <div class="md:col-span-2">
            <label class="{{ $label }}">Product colours</label>

            <p class="{{ $help }}">
                Optional general colour information. For selectable colours
                with individual stock, images or prices, add them as variants below.
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
                <template x-for="(color, i) in colors" :key="i">
                    <span class="inline-flex items-center gap-2 rounded-full border border-gray-300 px-3 py-1 text-sm dark:border-gray-700">
                        <span x-text="color"></span>

                        <input
                            type="hidden"
                            :name="`colors[${i}]`"
                            :value="color"
                        >

                        <button
                            type="button"
                            @click="colors.splice(i, 1)"
                            class="text-red-500"
                        >&times;</button>
                    </span>
                </template>
            </div>

            <div class="mt-3 flex gap-2">
                <input
                    type="text"
                    x-model="colorInput"
                    @keydown.enter.prevent="addColor()"
                    placeholder="e.g. Black"
                    class="{{ $field }}"
                >

                <button
                    type="button"
                    @click="addColor()"
                    class="shrink-0 rounded-lg border border-gray-300 px-4 text-sm dark:border-gray-700"
                >
                    Add colour
                </button>
            </div>
        </div>

        {{-- FLEXIBLE PRODUCT VARIANTS --}}

        <div class="md:col-span-2 border-t border-gray-100 pt-5 dark:border-white/5">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                        Additional purchase options
                    </h3>

                    <p class="{{ $help }}">
                        Create different combinations of colour, RAM, storage,
                        size, Gem or any other specification.
                    </p>
                </div>

                <button
                    type="button"
                    @click="addVariant()"
                    class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600"
                >
                    + Add Variant
                </button>
            </div>

            <div class="mt-5 space-y-5">

                <template x-for="(v, i) in variants" :key="v.id || i">

                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">

                        <div class="flex items-center justify-between gap-3">

                            <div>
                                <h4 class="font-semibold text-gray-800 dark:text-white/90">
                                    Variant <span x-text="i + 1"></span>
                                </h4>

                                <p class="text-xs text-gray-400">
                                    This is an additional purchasable option with its own inventory.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="variants.splice(i, 1)"
                                class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-500 hover:bg-red-50"
                            >
                                Remove
                            </button>

                        </div>

                        <input
                            type="hidden"
                            :name="`variants[${i}][id]`"
                            x-model="v.id"
                        >

                        {{-- VARIANT NAME --}}

                        <div class="mt-4">
                            <label class="{{ $label }}">Variant Name</label>

                            <input
                                type="text"
                                :name="`variants[${i}][name]`"
                                x-model="v.name"
                                placeholder="e.g. Black / 8GB / With Gem"
                                class="{{ $field }}"
                            >

                            <p class="{{ $help }}">
                                You can enter a name manually or leave it blank
                                to generate it from the attributes.
                            </p>
                        </div>

                        {{-- VARIANT DESCRIPTION --}}

                        <div class="mt-5">
                            <label class="{{ $label }}">Variant Description</label>
                            <textarea
                                :name="`variants[${i}][description]`"
                                x-model="v.description"
                                rows="3"
                                placeholder="Optional. Leave blank to use the common product description."
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                            ></textarea>
                            <p class="{{ $help }}">Shown when this variant is selected. Leave empty to use the common description.</p>
                        </div>

                        {{-- VARIANT SPECIFICATIONS --}}

                        <div class="mt-5 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h5 class="text-sm font-semibold text-gray-800 dark:text-white/90">Variant Specifications</h5>
                                    <p class="{{ $help }}">Optional details specific to this option. Common specifications remain as fallback.</p>
                                </div>
                                <button type="button" @click="v.specifications.push({label:'', value:''})" class="text-sm font-medium text-brand-500">+ Add specification</button>
                            </div>

                            <div class="mt-3 space-y-2">
                                <template x-for="(spec, j) in v.specifications" :key="j">
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_1fr_auto]">
                                        <input type="text" :name="`variants[${i}][specifications][${j}][label]`" x-model="spec.label" placeholder="Specification (e.g. Frame colour)" class="{{ $field }}">
                                        <input type="text" :name="`variants[${i}][specifications][${j}][value]`" x-model="spec.value" placeholder="Value (e.g. Tortoise brown)" class="{{ $field }}">
                                        <button type="button" @click="v.specifications.splice(j, 1)" class="h-11 rounded-lg border border-red-200 px-4 text-red-500">&times;</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- ATTRIBUTES --}}

                        <div class="mt-5 rounded-lg bg-gray-50 p-3 dark:bg-gray-900">

                            <div class="flex items-center justify-between gap-2">
                                <h5 class="text-sm font-semibold text-gray-800 dark:text-white/90">
                                    Variant Attributes
                                </h5>

                                <button
                                    type="button"
                                    @click="addAttribute(v)"
                                    class="text-sm font-medium text-brand-500"
                                >
                                    + Add Attribute
                                </button>
                            </div>

                            <p class="{{ $help }}">
                                Examples: Colour = Black, RAM = 8GB,
                                Storage = 128GB, Gem = With Gem.
                            </p>

                            <div class="mt-3 space-y-2">

                                <template x-for="(attribute, j) in v.attributes" :key="j">

                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_1fr_auto]">

                                        <input
                                            type="text"
                                            :name="`variants[${i}][attributes][${j}][key]`"
                                            x-model="attribute.key"
                                            placeholder="Attribute name (e.g. RAM)"
                                            class="{{ $field }}"
                                        >

                                        <input
                                            type="text"
                                            :name="`variants[${i}][attributes][${j}][value]`"
                                            x-model="attribute.value"
                                            placeholder="Value (e.g. 8GB)"
                                            class="{{ $field }}"
                                        >

                                        <button
                                            type="button"
                                            @click="v.attributes.splice(j, 1)"
                                            class="h-11 rounded-lg border border-red-200 px-4 text-red-500"
                                        >
                                            &times;
                                        </button>

                                    </div>

                                </template>

                            </div>

                            <div class="mt-3 rounded-lg bg-white p-3 text-xs text-gray-500 dark:bg-gray-800">
                                <strong>Combination preview:</strong>
                                <span x-text="variantName(v) || 'Add attributes to create a combination'"></span>
                            </div>

                        </div>

                        {{-- PRICE AND STOCK --}}

                        <div class="mt-5">
                            <h5 class="text-sm font-semibold text-gray-800 dark:text-white/90">
                                Price & Stock
                            </h5>

                            <p class="{{ $help }}">
                                Leave price empty to inherit the parent product price.
                                Leave sale price empty for no variant-specific sale.
                            </p>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">

                                <div>
                                    <label class="{{ $label }}">Variant SKU</label>

                                    <input
                                        type="text"
                                        :name="`variants[${i}][sku]`"
                                        x-model="v.sku"
                                        maxlength="100"
                                        placeholder="Automatically suggested SKU"
                                        class="{{ $field }}"
                                    >

                                    <p class="{{ $help }}">
                                        You can edit this SKU.
                                    </p>

                                    <template x-if="v.sku">
                                        <p class="mt-1 text-xs text-gray-500" x-text="v.sku"></p>
                                    </template>
                                </div>

                                <div>
                                    <label class="{{ $label }}">Regular Price (₹)</label>

                                    <input
                                        type="number"
                                        :name="`variants[${i}][price]`"
                                        x-model="v.price"
                                        min="0"
                                        step="0.01"
                                        placeholder="Use default price"
                                        class="{{ $field }}"
                                    >
                                </div>

                                <div>
                                    <label class="{{ $label }}">Sale Price (₹)</label>

                                    <input
                                        type="number"
                                        :name="`variants[${i}][sale_price]`"
                                        x-model="v.sale_price"
                                        min="0"
                                        step="0.01"
                                        placeholder="Optional"
                                        class="{{ $field }}"
                                    >
                                </div>

                                <div>
                                    <label class="{{ $label }}">Available Stock</label>

                                    <input
                                        type="number"
                                        :name="`variants[${i}][stock]`"
                                        x-model="v.stock"
                                        min="0"
                                        required
                                        class="{{ $field }}"
                                    >
                                </div>

                            </div>
                        </div>

                        {{-- VARIANT IMAGE --}}

                        <div class="mt-5">

                            <label class="{{ $label }}">Variant Image</label>

                            <input
                                type="file"
                                :name="`variant_images[${i}]`"
                                accept="image/*"
                                class="{{ $field }} h-auto py-2"
                                @change="v.remove_image = false; v.preview_url = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : ''"
                            >

                            <div
                                x-show="(v.preview_url || v.image_url) && !v.remove_image"
                                class="mt-3 flex items-center gap-3"
                            >
                                <img
                                    :src="v.preview_url || v.image_url"
                                    class="h-24 w-24 rounded-lg border border-gray-200 bg-white object-contain p-1"
                                    alt="Variant image preview"
                                >

                                <div class="text-xs text-gray-500">
                                    <p x-show="v.preview_url">New image selected</p>
                                    <p x-show="!v.preview_url && v.image_url">Current saved image</p>
                                    <button
                                        type="button"
                                        @click="v.remove_image = true; v.preview_url = ''"
                                        class="mt-2 text-sm text-red-500"
                                    >
                                        Remove image
                                    </button>
                                </div>
                            </div>

                            {{-- Submit this field only when an existing image is intentionally removed. --}}
                            <template x-if="v.remove_image && v.id">
                                <input
                                    type="hidden"
                                    :name="`remove_variant_image[${i}]`"
                                    :value="v.id"
                                >
                            </template>

                            <p class="{{ $help }}">
                                Upload a separate image for this variant.
                                If no image is uploaded, the main product image can be used.
                            </p>

                        </div>

                    </div>

                </template>

                <div
                    x-show="variants.length === 0"
                    class="rounded-lg border border-dashed border-gray-300 p-8 text-center dark:border-gray-700"
                >
                    <p class="text-sm text-gray-500">No additional options. Customers will purchase the default product above.</p>

                    <button
                        type="button"
                        @click="addVariant()"
                        class="mt-3 text-sm font-medium text-brand-500"
                    >
                        + Create first variant
                    </button>
                </div>

            </div>
        </div>

        {{-- GENERAL SPECIFICATIONS --}}

        <div class="md:col-span-2">

            <label class="{{ $label }}">General Product Specifications</label>

            <p class="{{ $help }}">
                These are common specifications displayed for the parent product.
                Use variant attributes for specifications that differ between variants.
            </p>

            <div class="mt-3 space-y-3">

                <template x-for="(row, i) in specs" :key="i">

                    <div class="flex gap-3">

                        <input
                            type="text"
                            :name="`specs[${i}][label]`"
                            x-model="row.label"
                            placeholder="e.g. Display"
                            class="{{ $field }}"
                        >

                        <input
                            type="text"
                            :name="`specs[${i}][value]`"
                            x-model="row.value"
                            placeholder="e.g. 1.77 inch"
                            class="{{ $field }}"
                        >

                        <button
                            type="button"
                            @click="specs.splice(i, 1)"
                            class="size-11 shrink-0 rounded-lg border border-gray-200 text-red-500 dark:border-gray-700"
                        >
                            &times;
                        </button>

                    </div>

                </template>

            </div>

            <button
                type="button"
                @click="specs.push({label:'', value:''})"
                class="mt-3 rounded-lg border border-gray-300 px-4 py-2 text-sm dark:border-gray-700"
            >
                + Add specification
            </button>

        </div>

        {{-- PRODUCT IMAGES --}}

        <div class="{{ $heading }}">Product Images</div>

        <div>
            <label class="{{ $label }}" for="product-main-image">Main Image</label>
            <input
                id="product-main-image"
                type="file"
                name="image"
                accept="image/*"
                class="{{ $field }} h-auto py-2"
            >

            <p class="{{ $help }}">Choose the main image customers see first.</p>

            <div id="main-image-preview" class="mt-3">
                @if($product->image_url)
                    <img
                        src="{{ $product->image_url }}"
                        alt="Current main product image"
                        class="h-28 w-28 rounded-lg border border-gray-200 bg-white object-contain p-1"
                    >
                    <p class="mt-1 text-xs text-gray-500">Current saved image</p>
                @endif
            </div>
        </div>


        <div>
            <label class="{{ $label }}">More images (gallery)</label>

            <input
                type="file"
                id="gallery-upload"
                name="gallery[]"
                multiple
                accept="image/*"
                class="{{ $field }} h-auto py-2"
            >

            <p class="{{ $help }}">
                Select images in multiple batches. You can upload up to 8 new images.
            </p>

            {{-- Newly selected image previews --}}
            <div
                id="new-gallery-preview"
                class="mt-3 flex flex-wrap gap-4"
            ></div>

            {{-- Previously uploaded images --}}
            @if($product->exists && $product->gallery)
                <div class="mt-4">
                    <p class="{{ $label }}">Previously uploaded images</p>

                    <div class="flex flex-wrap gap-4" id="product-gallery">
                        @foreach($product->gallery as $path)
                            <div
                                class="relative w-24 rounded-lg border border-gray-200 bg-white p-1"
                                data-gallery-item
                            >
                                <button
                                    type="button"
                                    data-gallery-delete
                                    data-delete-url="{{ route('admin.products.gallery.destroy', $product) }}"
                                    data-image-path="{{ $path }}"
                                    class="absolute right-1 top-1 z-10 rounded-full bg-white px-2 py-1 text-red-500 shadow"
                                >&times;</button>

                                <img
                                    src="{{ asset('storage/' . $path) }}"
                                    alt="Gallery image"
                                    class="h-20 w-full rounded object-contain"
                                >
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>


        {{-- DESCRIPTION --}}

        <div class="{{ $heading }}">Description</div>

        <div class="md:col-span-2">

            <textarea
                id="description"
                name="description"
                rows="5"
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            >{{ old('description', $product->description) }}</textarea>

            @error('description')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror

        </div>

    </div>

    {{-- FORM ERRORS --}}

    @if($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30">
            <p class="font-semibold text-red-600">
                Please correct the following errors:
            </p>

            <ul class="mt-2 list-disc pl-5 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SAVE --}}

    <div class="mt-6 flex gap-3">

        <button
            type="submit"
            class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600"
        >
            Save Product
        </button>

        <a
            href="{{ route('admin.products.index') }}"
            class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300"
        >
            Cancel
        </a>

    </div>

</form>

</x-common.component-card>

{{-- GALLERY IMAGE DELETE --}}

<script>
// Preview the newly selected main product image before upload.
document.getElementById('product-main-image')?.addEventListener('change', function () {
    const preview = document.getElementById('main-image-preview');
    preview.innerHTML = '';
    const file = this.files && this.files[0];
    if (!file) return;

    const image = document.createElement('img');
    image.src = URL.createObjectURL(file);
    image.alt = 'Selected main product image';
    image.className = 'h-28 w-28 rounded-lg border border-gray-200 bg-white object-contain p-1';
    preview.appendChild(image);

    const caption = document.createElement('p');
    caption.className = 'mt-1 text-xs text-gray-500';
    caption.textContent = 'New image selected';
    preview.appendChild(caption);
});

document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('gallery-upload');
    const preview = document.getElementById('new-gallery-preview');

    if (!input || !preview) return;

    let selectedFiles = new DataTransfer();

    function renderPreviews() {
        preview.innerHTML = '';

        Array.from(selectedFiles.files).forEach((file, index) => {
            const reader = new FileReader();

            reader.onload = function (event) {
                const card = document.createElement('div');

                card.className =
                    'relative w-24 rounded-lg border border-gray-200 bg-white p-2';

                const img = document.createElement('img');
                img.src = event.target.result;
                img.className = 'h-20 w-full rounded object-contain';

                const name = document.createElement('p');
                name.className = 'mt-1 truncate text-xs text-gray-500';
                name.textContent = file.name;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = '×';
                remove.className =
                    'absolute right-1 top-1 rounded-full bg-white px-2 text-red-500 shadow';

                remove.addEventListener('click', function () {
                    const updated = new DataTransfer();

                    Array.from(selectedFiles.files).forEach((item, i) => {
                        if (i !== index) updated.items.add(item);
                    });

                    selectedFiles = updated;
                    input.files = selectedFiles.files;

                    renderPreviews();
                });

                card.appendChild(remove);
                card.appendChild(img);
                card.appendChild(name);

                preview.appendChild(card);
            };

            reader.readAsDataURL(file);
        });
    }

    input.addEventListener('change', function () {
        const newlySelected = Array.from(input.files);

        for (const file of newlySelected) {
            const duplicate = Array.from(selectedFiles.files).some(
                existing =>
                    existing.name === file.name &&
                    existing.size === file.size &&
                    existing.lastModified === file.lastModified
            );

            if (duplicate) continue;

            if (selectedFiles.files.length >= 8) {
                alert('You can upload a maximum of 8 new gallery images.');
                break;
            }

            selectedFiles.items.add(file);
        }

        input.files = selectedFiles.files;

        renderPreviews();
    });
});

// Preview every selected gallery image. The input remains multiple, so all files upload together.
document.getElementById('product-gallery-input')?.addEventListener('change', function () {
    const preview = document.getElementById('new-gallery-preview');
    preview.innerHTML = '';
    const files = Array.from(this.files || []);

    if (files.length > 8) {
        alert('Please select no more than 8 gallery images at once.');
        this.value = '';
        return;
    }

    files.forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const card = document.createElement('div');
        card.className = 'w-24 rounded-lg border border-gray-200 bg-white p-1';
        const image = document.createElement('img');
        image.src = URL.createObjectURL(file);
        image.alt = file.name;
        image.className = 'h-20 w-full rounded object-contain';
        const caption = document.createElement('p');
        caption.className = 'mt-1 truncate text-xs text-gray-500';
        caption.textContent = file.name;
        card.append(image, caption);
        preview.appendChild(card);
    });
});

document.addEventListener('click', async function(event) {
    const button = event.target.closest('[data-gallery-delete]');

    if (!button) {
        return;
    }

    if (!confirm('Are you sure you want to delete this gallery image?')) {
        return;
    }

    button.disabled = true;

    try {
        const response = await fetch(button.dataset.deleteUrl, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                path: button.dataset.imagePath
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to delete image.');
        }

        button.closest('[data-gallery-item]').remove();

    } catch(error) {
        alert(error.message || 'Something went wrong.');
        button.disabled = false;
    }
});
</script>

@endsection
