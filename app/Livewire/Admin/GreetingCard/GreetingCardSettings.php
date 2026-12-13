<?php

namespace App\Livewire\Admin\GreetingCard;

use App\Support\GreetingCard;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin → Greeting Card: template PNG, optional background, page text and where/how
 * the visitor's name is drawn. The public page is the home page ("/").
 */
class GreetingCardSettings extends Component
{
    use WithFileUploads;

    public $enabled, $template, $old_template, $template_width, $template_height;
    public $background, $old_background, $remove_background = false;
    public $title, $description;
    public $name_x, $name_y, $name_max_width, $font_size, $font_family, $font_weight, $name_color;
    public $sample_name = 'আপনার নাম';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('greeting_card.view'), 403);

        $data = GreetingCard::settings();

        $this->enabled = (bool) $data['enabled'];
        $this->old_template = $data['template'];
        $this->old_background = $data['background'];
        $this->template_width = (int) $data['template_width'];
        $this->template_height = (int) $data['template_height'];
        $this->title = $data['title'];
        $this->description = $data['description'];
        $this->name_x = $data['name_x'];
        $this->name_y = $data['name_y'];
        $this->name_max_width = $data['name_max_width'];
        $this->font_size = $data['font_size'];
        $this->font_family = $data['font_family'];
        $this->font_weight = (string) $data['font_weight'];
        $this->name_color = $data['name_color'];
    }

    public function updatedTemplate(): void
    {
        $this->validateUpload('template', $this->templateRule());
        [$width, $height] = getimagesize($this->template->getRealPath());
        // Same scaling as on save, so the name position/size preview matches the stored file.
        [$this->template_width, $this->template_height] = $this->scaledSize($width, $height);
    }

    public function updatedBackground(): void
    {
        $this->validateUpload('background', $this->backgroundRule());
        $this->remove_background = false;
    }

    // Drop a bad file so the preview never calls temporaryUrl() on it.
    protected function validateUpload(string $field, string $rule): void
    {
        try {
            $this->validateOnly($field, [$field => $rule]);
        } catch (ValidationException $e) {
            $this->reset($field);
            throw $e;
        }
    }

    protected function templateRule(): string
    {
        return 'nullable|image|mimes:png|max:20480|dimensions:min_width=500,min_height=500';
    }

    protected function backgroundRule(): string
    {
        return 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240';
    }

    /** @return array{0:int,1:int} */
    protected function scaledSize(int $width, int $height): array
    {
        $max = (int) config('greeting_card.max_template_width', 1600);
        if ($width <= $max) {
            return [$width, $height];
        }

        return [$max, (int) round($height * $max / $width)];
    }

    public function removeBackground(): void
    {
        $this->reset('background');
        $this->remove_background = true; // file is deleted on Save
    }

    /**
     * Copy an upload into public/uploads/greeting-card and delete the file it replaces.
     * Timestamped name so browsers/CDNs don't serve a cached old image.
     */
    protected function storeUpload($file, string $prefix, ?string $old, bool $isTemplate = false): ?string
    {
        $dir = GreetingCard::uploadDir();
        File::ensureDirectoryExists(public_path($dir));
        $path = "{$dir}/{$prefix}-" . time() . '.' . $file->extension();

        $width = $isTemplate ? (int) getimagesize($file->getRealPath())[0] : 0;
        if ($isTemplate && $width > config('greeting_card.max_template_width', 1600)) {
            // Too wide for phones to edit smoothly: scale down (keeps transparency).
            $manager = extension_loaded('imagick') ? ImageManager::imagick() : ImageManager::gd();
            $manager->read($file->getRealPath())
                ->scaleDown(width: (int) config('greeting_card.max_template_width', 1600))
                ->toPng()
                ->save(public_path($path));
            [$this->template_width, $this->template_height] = getimagesize(public_path($path));
        } elseif (! copy($file->getRealPath(), public_path($path))) {
            return null;
        }

        $this->deleteFile($old);

        return $path;
    }

    // Only admin uploads are deleted, never the bundled default template.
    protected function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, GreetingCard::uploadDir() . '/') && is_file(public_path($path))) {
            unlink(public_path($path));
        }
    }

    public function updateSetting(): void
    {
        abort_unless(auth()->user()->can('greeting_card.manage'), 403);

        $this->validate([
            'template' => $this->templateRule(),
            'background' => $this->backgroundRule(),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'name_x' => 'required|numeric|min:0|max:100',
            'name_y' => 'required|numeric|min:0|max:100',
            'name_max_width' => 'required|numeric|min:5|max:100',
            'font_size' => 'required|integer|min:10|max:400',
            'font_family' => 'required|in:' . implode(',', array_keys(config('greeting_card.fonts'))),
            'font_weight' => 'required|in:400,700',
            'name_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        if ($this->template) {
            try {
                $path = $this->storeUpload($this->template, 'template', $this->old_template, true);
            } catch (\Throwable $e) {
                report($e);
                $path = null;
            }
            if (! $path) {
                $this->addError('template', 'Could not save the template file.');

                return;
            }
            $this->old_template = $path;
            $this->template = null;
        }

        if ($this->background) {
            $path = $this->storeUpload($this->background, 'background', $this->old_background);
            if (! $path) {
                $this->addError('background', 'Could not save the background file.');

                return;
            }
            $this->old_background = $path;
            $this->background = null;
        } elseif ($this->remove_background) {
            $this->deleteFile($this->old_background);
            $this->old_background = null;
        }
        $this->remove_background = false;

        GreetingCard::save([
            'enabled' => (bool) $this->enabled,
            'template' => $this->old_template,
            'background' => $this->old_background,
            'template_width' => (int) $this->template_width,
            'template_height' => (int) $this->template_height,
            'title' => $this->title,
            'description' => $this->description ?? '',
            'name_x' => round((float) $this->name_x, 2),
            'name_y' => round((float) $this->name_y, 2),
            'name_max_width' => round((float) $this->name_max_width, 2),
            'font_size' => (int) $this->font_size,
            'font_family' => $this->font_family,
            'font_weight' => (string) $this->font_weight,
            'name_color' => $this->name_color,
        ]);

        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->log('Greeting card settings were updated');

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Greeting card settings updated!']);
    }

    public function render()
    {
        return view('livewire.admin.greeting-card.settings', [
            'fonts' => array_keys(config('greeting_card.fonts')),
        ])->layout('layouts.admin.admin');
    }
}
