<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Models\HasPublicId;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanctum_can_create_a_personal_access_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('foundation-audit');

        $this->assertNotEmpty($token->plainTextToken);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->getKey(),
            'name' => 'foundation-audit',
        ]);
    }

    public function test_spatie_permission_can_assign_a_role_and_permission(): void
    {
        $permission = Permission::create([
            'name' => 'foundation.audit',
            'guard_name' => 'web',
        ]);

        $role = Role::create([
            'name' => 'foundation-auditor',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            // Team-enabled Spatie requires a non-null pivot scope for assignments.
            // Shop reserves vendor_id=0 for platform-level assignments.
            $registrar->setPermissionsTeamId(0);
            $user->assignRole($role);

            $this->assertTrue($user->hasRole('foundation-auditor'));
            $this->assertTrue($user->hasPermissionTo('foundation.audit'));
            $this->assertDatabaseHas('model_has_roles', [
                'vendor_id' => 0,
                'model_id' => $user->getKey(),
                'model_type' => User::class,
                'role_id' => $role->getKey(),
            ]);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }

    public function test_media_library_can_store_a_file_on_the_local_disk(): void
    {
        Schema::create('phase_zero_media_probes', static function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        Storage::fake('local');

        $model = FoundationMediaProbe::query()->create();
        $media = $model
            ->addMedia(UploadedFile::fake()->create('foundation.txt', 1, 'text/plain'))
            ->toMediaCollection('foundation', 'local');

        $this->assertDatabaseHas('media', [
            'id' => $media->getKey(),
            'collection_name' => 'foundation',
        ]);

        $this->assertTrue(
            Storage::disk('local')->exists($media->getPathRelativeToRoot())
        );
    }

    public function test_scout_collection_driver_can_find_a_searchable_model(): void
    {
        config()->set('scout.driver', 'collection');

        Schema::create('phase_zero_scout_probes', static function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });

        FoundationScoutProbe::query()->create([
            'title' => 'Shop Foundation Search Needle',
        ]);

        $results = FoundationScoutProbe::search('Foundation Search Needle')->get();

        $this->assertCount(1, $results);
        $this->assertSame('Shop Foundation Search Needle', $results->first()->title);
    }

    public function test_brick_money_keeps_exact_decimal_amount_and_currency(): void
    {
        $money = Money::of('123.45', 'USD');

        $this->assertSame('123.45', (string) $money->getAmount());
        $this->assertSame('USD', $money->getCurrency()->getCurrencyCode());
    }

    public function test_public_id_trait_generates_a_ulid_and_uses_it_for_route_binding(): void
    {
        Schema::create('phase_zero_public_id_probes', static function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name');
            $table->timestamps();
        });

        $model = FoundationPublicIdProbe::query()->create([
            'name' => 'Shop Phase Zero',
        ]);

        $this->assertMatchesRegularExpression(
            '/^[0-9A-HJKMNP-TV-Z]{26}$/',
            (string) $model->public_id
        );
        $this->assertSame('public_id', $model->getRouteKeyName());
    }
}

class FoundationMediaProbe extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'phase_zero_media_probes';

    protected $guarded = [];
}

class FoundationScoutProbe extends Model
{
    use Searchable;

    protected $table = 'phase_zero_scout_probes';

    protected $guarded = [];

    public function toSearchableArray(): array
    {
        return [
            'title' => $this->getAttribute('title'),
        ];
    }
}

class FoundationPublicIdProbe extends Model
{
    use HasPublicId;

    protected $table = 'phase_zero_public_id_probes';

    protected $guarded = [];
}
