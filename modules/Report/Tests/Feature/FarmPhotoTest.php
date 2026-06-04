<?php

use Modules\Report\Farm;
use Modules\Media\Media;
use Illuminate\Support\Str;

/**
 * Regressão do PDF: a foto da fazenda não aparecia no topo do relatório.
 *
 * Causa: Farm::photo (e Farm::image_url, exposto no /sync/pull) buscava a mídia
 * na collection 'photo', mas o app (farms-insert.ts) envia a foto do cadastro
 * da fazenda na collection 'galerias'. Mismatch → photo null → o PDF caía na
 * imagem estática (img-left.png) e o app recebia image_url null.
 */
function makeGaleriasMedia(string $url): Media
{
    return Media::create([
        'name'         => 'foto.jpg',
        'file_name'    => 'foto.jpg',
        'mime_type'    => 'image/jpeg',
        'path'         => 'uploads/foto.jpg',
        'original_url' => $url,
        'disk'         => 'public',
        'visibility'   => 'public',
        'file_hash'    => (string) Str::uuid(),
        'collection'   => 'galerias',
        'size'         => 1234,
    ]);
}

it('Farm::photo retorna a mídia da collection galerias (foto do cadastro)', function () {
    $farm  = Farm::factory()->create();
    $media = makeGaleriasMedia('https://example.com/fazenda.jpg');
    $media->attachTo('farms', (string) $farm->id);

    $farm->refresh();

    expect($farm->photo)->not->toBeNull();
    expect((string) $farm->photo->id)->toBe((string) $media->id);
    expect($farm->image_url)->toBe('https://example.com/fazenda.jpg');
});
