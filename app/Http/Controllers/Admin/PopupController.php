<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Setting;
use App\Support\ImageStorage;
use App\Support\PopupContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * El pop-up de la portada. Vive en la tabla de ajustes (claves popup_*) porque
 * hay uno solo; lo que lo arma para las visitas es PageController::popup().
 */
class PopupController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Popup/Edit', [
            'popup' => self::values(),
            'events' => Event::visible()->ordered()->get()
                ->map(fn (Event $event) => ['id' => $event->id, 'title' => $event->title, 'date_label' => $event->date_label])
                ->values(),
            'classes' => PopupContent::classes(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $current = Setting::get('popup_image_path');

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'mode' => ['required', Rule::in(['once', 'until_dismissed'])],
            'kind' => ['required', Rule::in(['image', 'event', 'class'])],
            'text' => ['nullable', 'string', 'max:1000'],
            'event_id' => ['nullable', 'required_if:kind,event', 'integer', Rule::exists('events', 'id')],
            'section_id' => ['nullable', 'required_if:kind,class', 'integer', Rule::exists('sections', 'id')->where('type', 'class_info')],
            'image_path' => ['nullable', 'string'],
            'files.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'event_id.required_if' => 'Elegí el evento que va en el pop-up.',
            'section_id.required_if' => 'Elegí la clase, el curso o el retiro que va en el pop-up.',
            'section_id.exists' => 'Esa ficha ya no existe: elegí otra.',
        ]);

        // Sólo al encenderlo: si la ficha ya terminó, apagar el pop-up tiene que poderse igual.
        if ($data['kind'] === 'class' && $request->boolean('enabled') && ! PopupContent::findClass($data['section_id'])) {
            return back()->withErrors(['section_id' => 'Esa ficha ya terminó o no está publicada: elegí otra.']);
        }

        // Con "Imagen y texto" tiene que quedar una imagen: la que se sube o la que ya estaba.
        $keepsImage = $request->hasFile('files.image') || ($current && filled($data['image_path'] ?? null));

        if ($data['kind'] === 'image' && ! $keepsImage) {
            return back()->withErrors(['files.image' => 'Subí la imagen del pop-up.']);
        }

        if ($request->hasFile('files.image')) {
            Setting::set('popup_image_path', ImageStorage::replace($request->file('files.image'), 'popup', $current));
        } elseif ($current && blank($data['image_path'] ?? null)) {
            ImageStorage::delete($current);
            Setting::set('popup_image_path', null);
        }

        Setting::set('popup_enabled', $request->boolean('enabled') ? '1' : null);
        Setting::set('popup_mode', $data['mode']);
        Setting::set('popup_kind', $data['kind']);
        Setting::set('popup_text', $data['text'] ?? null);
        Setting::set('popup_event_id', $data['kind'] === 'event' ? (string) $data['event_id'] : null);
        Setting::set('popup_section_id', $data['kind'] === 'class' ? (string) $data['section_id'] : null);
        // Contenido nuevo, versión nueva: a quien había cerrado el anterior le vuelve a aparecer.
        Setting::set('popup_version', (string) now()->timestamp);

        // Apagado también se guarda, para prepararlo antes; pero se avisa, porque un
        // "guardado" a secas se lee como "publicado".
        return back()->with('success', $request->boolean('enabled')
            ? 'Pop-up guardado.'
            : 'Pop-up guardado, pero está apagado: no le aparece a nadie.');
    }

    /** @return array<string, mixed> */
    private static function values(): array
    {
        return [
            'enabled' => Setting::get('popup_enabled') === '1',
            'mode' => Setting::get('popup_mode', 'once'),
            'kind' => Setting::get('popup_kind', 'image'),
            'text' => Setting::get('popup_text'),
            'event_id' => ($id = Setting::get('popup_event_id')) ? (int) $id : null,
            'section_id' => ($id = Setting::get('popup_section_id')) ? (int) $id : null,
            'image_path' => Setting::get('popup_image_path'),
        ];
    }
}
