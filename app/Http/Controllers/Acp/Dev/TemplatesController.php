<?php

namespace App\Http\Controllers\Acp\Dev;

use App\Domain\Config;
use App\Domain\Life\Action\ConvertTemplateImagesAction;
use App\Domain\Life\Action\FindTripTemplatesAction;
use App\Domain\Life\Models\Trip;
use App\Services\Breadcrumbs;
use Illuminate\Http\Request;

class TemplatesController
{
    public function index(Request $request, FindTripTemplatesAction $findTripTemplates)
    {
        $filter = $request->string('filter')->toString();
        $finished = $request->query('finished');
        $translated = $request->has('translated') ? $request->boolean('translated') : null;

        $templates = collect();
        $total = (object) ['pics' => 0];
        $languages = Config::Locales->get();

        foreach ($languages as $lang => $ary) {
            $total->{$lang} = 0;
        }

        foreach ($findTripTemplates->execute() as $template) {
            $templateName = $template->getBasename('.blade.php');

            if (!str_contains($templateName, $filter)) {
                continue;
            }

            $contents = $template->getContents();

            if ($finished !== 'any') {
                $hasUnhandledImages = preg_match('#^[A-Za-z_\d]+\.[a-z]{3,4}\r?$#m', $contents) === 1;

                if ($finished !== 'yes' && !$hasUnhandledImages) {
                    continue;
                }

                if ($finished === 'yes' && $hasUnhandledImages) {
                    continue;
                }
            }

            $i18n = collect($languages)
                ->keys()
                ->flip()
                ->map(static fn ($value, $key) => substr_count($contents, "@{$key}\n"))
                ->all();

            if ($translated === false && $i18n['ru'] === $i18n['en']) {
                continue;
            }

            if ($translated === true && $i18n['ru'] !== $i18n['en']) {
                continue;
            }

            foreach ($languages as $lang => $ary) {
                $total->{$lang} += $i18n[$lang];
            }

            $pics = preg_match_all('/\.jpe?g/', $contents);
            $total->pics += $pics;

            $routeParameters = [$templateName];

            if (preg_match('/^(.+)-part-(\d+)$/', $templateName, $matches)) {
                $routeParameters = ['template' => $matches[1], 'part' => (int) $matches[2]];
            }

            $templates->push((object) [
                'www' => path([TemplatesController::class, 'show'], $routeParameters),
                'name' => $templateName,
                'i18n' => (object) $i18n,
                'pics' => $pics,
            ]);
        }

        return view('acp.dev.templates.index', [
            'total' => $total,
            'templates' => $templates,
        ]);
    }

    public function show(
        Request $request,
        ConvertTemplateImagesAction $convertTemplateImages,
        Breadcrumbs $breadcrumbs,
        string $template,
    ) {
        // Внутренние ссылки на шаблоны
        $template = str_replace('.', '_', $template);
        $slug = str_replace('_', '.', $template);

        $breadcrumbs->push($slug);

        $trip = Trip::query()->first();
        $trip->slug = $slug;

        if ($request->boolean('images')) {
            $part = $request->integer('part');
            $editableTemplate = $part
                ? "{$template}-part-{$part}"
                : $template;
            $path = resource_path("views/life/trips/{$editableTemplate}.blade.php");
            \File::put($path, $convertTemplateImages->execute(\File::get($path)));
        }

        \Head::title($slug);

        return view('acp.dev.templates.show', [
            'trip' => $trip,
            'extends' => "life.trips.{$template}",
        ]);
    }
}
