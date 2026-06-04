<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Report\Farm;
use Modules\Tenant\Tenant;
use Modules\User\User;

/**
 * Regressão: o upload de mídia valida `model_id` contra o model relatável.
 *
 * Bug original (logs sync.image.upload.failed, app 2.3.9): `Report`, `ReportLine`
 * e `Farm` são MongoDB com $primaryKey = '_id'. A validação fazia
 * `where('id', $value)`, que NUNCA encontra documento Mongo (a chave é `_id`),
 * derrubando todo upload de imagem de galeria em 422 — silenciosamente, já que
 * o push dos dados passa e só a foto fica retida na fila do app.
 *
 * O fix usa `whereKey()` (via Rule RelatableModelId), portável entre a PK `_id`
 * do Mongo e a PK `id` do MySQL.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->tenant = Tenant::factory()->create();
});

describe('Media upload — model_id em models relatáveis', function () {

    it('aceita upload para um Farm (Mongo, _id) existente', function () {
        $farm = Farm::factory()->create();

        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('media.store'), [
            'file'       => UploadedFile::fake()->image('foto-farm.jpg'),
            'model'      => 'farms',
            'model_id'   => (string) $farm->id,
            'collection' => 'galerias',
        ]);

        $response->assertCreated();
    });

    it('rejeita upload quando o model_id não existe no Mongo', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('media.store'), [
            'file'       => UploadedFile::fake()->image('foto-fantasma.jpg'),
            'model'      => 'farms',
            'model_id'   => (string) Str::uuid(),
            'collection' => 'galerias',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('model_id');
    });

    it('preserva validação para models MySQL (users, PK id)', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('media.store'), [
            'file'       => UploadedFile::fake()->image('foto-user.jpg'),
            'model'      => 'users',
            'model_id'   => (string) $user->id,
            'collection' => 'galerias',
        ]);

        $response->assertCreated();
    });
});
