<?php

use App\Models\Facility;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

function pricingAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole('admin');

    return $user;
}

function pricingType(int $price = 500000, int $capacity = 2): RoomType
{
    return RoomType::unguarded(fn () => RoomType::create([
        'name' => 'Tipe ' . uniqid(),
        'slug' => 'tipe-' . uniqid(),
        'base_price' => $price,
        'capacity' => $capacity,
    ]));
}

// ---------- 1. Status unit kamar ----------

test('unit kamar baru otomatis berstatus tersedia bila status tidak dikirim', function () {
    $type = pricingType();

    $this->actingAs(pricingAdmin())
        ->post(route('rooms.store'), ['room_number' => '101', 'room_type_id' => $type->id, 'floor' => 1])
        ->assertRedirect(route('rooms.index'));

    $this->assertDatabaseHas('rooms', ['room_number' => '101', 'status' => 'tersedia']);
});

test('unit kamar baru tidak boleh dibuat dengan status terisi', function () {
    $type = pricingType();

    $this->actingAs(pricingAdmin())
        ->post(route('rooms.store'), ['room_number' => '102', 'room_type_id' => $type->id, 'floor' => 1, 'status' => 'terisi'])
        ->assertSessionHasErrors('status');

    $this->assertDatabaseMissing('rooms', ['room_number' => '102']);
});

test('unit kamar baru boleh berstatus maintenance', function () {
    $type = pricingType();

    $this->actingAs(pricingAdmin())
        ->post(route('rooms.store'), ['room_number' => '103', 'room_type_id' => $type->id, 'floor' => 1, 'status' => 'maintenance'])
        ->assertRedirect(route('rooms.index'));

    $this->assertDatabaseHas('rooms', ['room_number' => '103', 'status' => 'maintenance']);
});

test('form tambah unit hanya menampilkan pilihan tersedia dan maintenance', function () {
    pricingType();

    $html = $this->actingAs(pricingAdmin())->get(route('rooms.create'))->assertOk()->getContent();

    expect($html)->toContain('value="tersedia"')
        ->and($html)->toContain('value="maintenance"')
        ->and($html)->not->toContain('value="terisi"');
});

test('edit unit yang sedang terisi tanpa memilih status mempertahankan status lama', function () {
    $type = pricingType();
    $room = Room::create(['room_type_id' => $type->id, 'room_number' => '104', 'floor' => 1, 'status' => 'terisi']);

    $this->actingAs(pricingAdmin())
        ->get(route('rooms.edit', $room))->assertOk();

    $this->actingAs(pricingAdmin())
        ->put(route('rooms.update', $room), ['room_number' => '104', 'room_type_id' => $type->id, 'floor' => 2])
        ->assertRedirect(route('rooms.index'));

    expect($room->fresh()->status)->toBe('terisi')->and($room->fresh()->floor)->toBe(2);
});

test('update unit menolak status terisi dari form', function () {
    $type = pricingType();
    $room = Room::create(['room_type_id' => $type->id, 'room_number' => '105', 'floor' => 1]);

    $this->actingAs(pricingAdmin())
        ->put(route('rooms.update', $room), ['room_number' => '105', 'room_type_id' => $type->id, 'floor' => 1, 'status' => 'terisi'])
        ->assertSessionHasErrors('status');
});

// ---------- 2. Tarif berdasarkan fasilitas ----------

test('tarif per malam = tarif dasar + total biaya fasilitas', function () {
    $type = pricingType(650000);
    $wifi = Facility::create(['name' => 'Wi-Fi', 'additional_price' => 0]);
    $bath = Facility::create(['name' => 'Bathtub', 'additional_price' => 150000]);
    $bar = Facility::create(['name' => 'Mini Bar', 'additional_price' => 50000]);
    $type->facilities()->sync([$wifi->id, $bath->id, $bar->id]);

    $type = RoomType::with('facilities')->find($type->id);

    expect($type->facilities_total)->toBe(200000.0)
        ->and($type->nightly_rate)->toBe(850000.0);
});

test('kolom additional_price default 0', function () {
    $facility = Facility::create(['name' => 'Gratisan']);

    expect((float) $facility->fresh()->additional_price)->toBe(0.0);
});

test('admin dapat mengatur biaya tambahan fasilitas dan nilai negatif ditolak', function () {
    $admin = pricingAdmin();

    $this->actingAs($admin)
        ->post(route('facilities.store'), ['name' => 'Airport Shuttle', 'additional_price' => 100000])
        ->assertRedirect(route('facilities.index'));

    $facility = Facility::where('name', 'Airport Shuttle')->first();
    expect((float) $facility->additional_price)->toBe(100000.0);

    $this->actingAs($admin)
        ->put(route('facilities.update', $facility), ['name' => 'Airport Shuttle', 'additional_price' => 120000])
        ->assertRedirect(route('facilities.index'));
    expect((float) $facility->fresh()->additional_price)->toBe(120000.0);

    $this->actingAs($admin)
        ->post(route('facilities.store'), ['name' => 'Minus', 'additional_price' => -5])
        ->assertSessionHasErrors('additional_price');
});

test('reservasi memakai tarif dasar ditambah biaya fasilitas', function () {
    $type = pricingType(500000);
    $bath = Facility::create(['name' => 'Bathtub', 'additional_price' => 100000]);
    $type->facilities()->sync([$bath->id]);
    $room = Room::create(['room_type_id' => $type->id, 'room_number' => '201', 'floor' => 2]);

    $admin = pricingAdmin();
    $this->actingAs($admin)
        ->post(route('reservations.store'), [
            'room_id' => $room->id,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('reservations', ['room_id' => $room->id, 'total_nights' => 2, 'total_price' => 1200000]);
});

test('halaman daftar dan form unit menampilkan rincian tarif', function () {
    $type = pricingType(500000);
    $bath = Facility::create(['name' => 'Bathtub', 'additional_price' => 100000]);
    $type->facilities()->sync([$bath->id]);
    $room = Room::create(['room_type_id' => $type->id, 'room_number' => '202', 'floor' => 2]);
    $admin = pricingAdmin();

    $index = $this->actingAs($admin)->get(route('rooms.index'))->assertOk()->getContent();
    expect($index)->toContain('600.000')->and($index)->toContain('Dasar Rp 500.000 + Fasilitas Rp 100.000');

    $this->actingAs($admin)->get(route('rooms.create'))->assertOk()->assertSee('Rincian Tarif');
    $this->actingAs($admin)->get(route('rooms.edit', $room))->assertOk()->assertSee('Rincian Tarif');
    $this->actingAs($admin)->get(route('rooms.show', $room))->assertOk()->assertSee('Rincian Tarif');
    $this->actingAs($admin)->get(route('room-types.index'))->assertOk();
    $this->actingAs($admin)->get(route('room-types.edit', $type))->assertOk();
    $this->actingAs($admin)->get(route('facilities.index'))->assertOk()->assertSee('Biaya Tambahan');
    $this->actingAs($admin)->get(route('reservations.create'))->assertOk();
});

// ---------- 3. Kapasitas maksimal 5 ----------

test('kapasitas tipe kamar maksimal 5 tamu', function () {
    $admin = pricingAdmin();

    $this->actingAs($admin)
        ->post(route('room-types.store'), ['name' => 'Besar', 'base_price' => 500000, 'capacity' => 6])
        ->assertSessionHasErrors('capacity');

    $this->actingAs($admin)
        ->post(route('room-types.store'), ['name' => 'Pas Lima', 'base_price' => 500000, 'capacity' => 5])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('room_types', ['name' => 'Pas Lima', 'capacity' => 5]);
});

test('update kapasitas tipe kamar di atas 5 ditolak dan form memakai max 5', function () {
    $admin = pricingAdmin();
    $type = pricingType(500000, 2);

    $this->actingAs($admin)
        ->put(route('room-types.update', $type), ['name' => $type->name, 'base_price' => 500000, 'capacity' => 8])
        ->assertSessionHasErrors('capacity');

    $this->actingAs($admin)->get(route('room-types.create'))->assertOk()->assertSee('max="5"', false);
    $this->actingAs($admin)->get(route('room-types.edit', $type))->assertOk()->assertSee('max="5"', false);
});
