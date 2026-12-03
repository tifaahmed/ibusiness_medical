<?php

namespace App\Http\Controllers\Admin\CardTemplate\Back;

use App\Http\Controllers\Controller;
use App\Models\CardTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Saves a template's back side: which pieces show, what they say, and the two
 * uploads (background artwork, logo). Everything that shows a card back reads
 * it from the template, so one save reaches the guest page, the admin
 * membership page and the downloads alike.
 */
class AdminCardTemplateBackController extends Controller
{
    public function __invoke(Request $request, CardTemplate $cardTemplate): JsonResponse
    {
        $settings = json_decode((string) $request->input('settings', '[]'), true);
        if (! is_array($settings)) {
            return response()->json(['message' => 'The back settings could not be read.'], 422);
        }

        $rules = [
            'enabled' => ['required', 'boolean'],
            // "Front only": members are shown no back at all.
            'hidden' => ['nullable', 'boolean'],
            'back_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'back_logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'back_qr' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'qrcode.value' => ['nullable', 'string', 'max:500'],
            'qrcode.mode' => ['nullable', 'in:url,image'],
            'qrcode.padding' => ['nullable', 'numeric', 'between:0,0.3'],
            'qrcode.corners' => ['nullable', 'in:sharp,rounded'],
        ];
        foreach (['logo', 'slogan', 'title', 'website', 'qrcode'] as $key) {
            $rules["{$key}.visible"] = ['required', 'boolean'];
            foreach (['x', 'y'] as $axis) {
                $rules["{$key}.{$axis}"] = ['required', 'numeric', 'between:-1,2'];
            }
            foreach (['width', 'height'] as $size) {
                $rules["{$key}.{$size}"] = ['required', 'numeric', 'between:0.01,2'];
            }
        }
        foreach (['slogan', 'title', 'website'] as $key) {
            $rules["{$key}.text"] = ['nullable', 'string', 'max:120'];
            $rules["{$key}.color"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
            $rules["{$key}.font_size"] = ['required', 'numeric', 'between:1,200'];
            $rules["{$key}.direction"] = ['required', 'in:ltr,rtl,center'];
        }

        $validator = Validator::make($settings + $request->only(['back_image', 'back_logo', 'back_qr']), $rules);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        try {
            $clean = $validator->validated();
            unset($clean['back_image'], $clean['back_logo'], $clean['back_qr']);

            // The QR image path is never taken from the client: it is the one
            // already stored, a fresh upload, or nothing.
            $clean['hidden'] = (bool) ($clean['hidden'] ?? false);
            $clean['qrcode']['mode'] = $clean['qrcode']['mode'] ?? 'url';
            $clean['qrcode']['padding'] = (float) ($clean['qrcode']['padding'] ?? 0.08);
            $clean['qrcode']['corners'] = $clean['qrcode']['corners'] ?? 'sharp';
            $clean['qrcode']['image'] = $cardTemplate->back_settings['qrcode']['image'] ?? null;
            if ($request->hasFile('back_qr')) {
                $clean['qrcode']['image'] = 'storage/'.$request->file('back_qr')->store('card-templates', 'public');
            } elseif ($request->boolean('remove_back_qr')) {
                $clean['qrcode']['image'] = null;
            }

            $data = ['back_settings' => $clean];

            foreach (['back_image', 'back_logo'] as $column) {
                if ($request->hasFile($column)) {
                    $data[$column] = 'storage/'.$request->file($column)->store('card-templates', 'public');
                } elseif ($request->boolean("remove_{$column}")) {
                    $data[$column] = null;
                }
            }

            $cardTemplate->update($data);
        } catch (\Throwable $e) {
            Log::error('Saving a card template back failed', [
                'card_template_id' => $cardTemplate->id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'The back side could not be saved. Please try again.'], 500);
        }

        return response()->json(['data' => $cardTemplate->fresh()]);
    }
}
