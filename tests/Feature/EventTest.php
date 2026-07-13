<?php

use App\Models\User;
use App\Models\Kategori;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can create event with tickets and image', function () {
    Storage::fake('public');

    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori = Kategori::create(['nama' => 'Musik']);

    $image = UploadedFile::fake()->image('test_event.jpg');

    $response = $this->actingAs($admin)
        ->post('/admin/events', [
            'judul' => 'Konser Rock Akbar',
            'kategori_id' => $kategori->id,
            'lokasi' => 'Stadion Senayan',
            'tanggal_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'deskripsi' => 'Konser musik rock terbesar tahun ini.',
            'gambar' => $image,
            'tikets' => [
                ['tipe' => 'reguler', 'harga' => 50000, 'stok' => 100],
                ['tipe' => 'premium', 'harga' => 150000, 'stok' => 50],
            ]
        ]);

    $response->assertRedirect('/admin/events');
    $response->assertSessionHas('success', 'Event berhasil dibuat.');

    // Verify event in DB
    $this->assertDatabaseHas('events', [
        'judul' => 'Konser Rock Akbar',
        'kategori_id' => $kategori->id,
    ]);

    $event = Event::where('judul', 'Konser Rock Akbar')->first();
    expect($event->tikets)->toHaveCount(2);

    // Verify image in storage
    Storage::disk('public')->assertExists($event->gambar);
});

test('admin can filter, search and sort events', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori1 = Kategori::create(['nama' => 'Musik']);
    $kategori2 = Kategori::create(['nama' => 'Teater']);

    // Create events
    $event1 = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori1->id,
        'judul' => 'Konser Jazz Bandung',
        'lokasi' => 'Bandung',
        'tanggal_waktu' => now()->addDays(1),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi Jazz'
    ]);

    $event2 = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori2->id,
        'judul' => 'Teater Shakespeare',
        'lokasi' => 'Jakarta',
        'tanggal_waktu' => now()->addDays(5),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi Teater'
    ]);

    // 1. Verify index page works
    $response = $this->actingAs($admin)->get('/admin/events');
    $response->assertOk();

    // 2. Verify search works (by judul)
    $responseSearch = $this->actingAs($admin)->get('/admin/events?search=Jazz');
    $responseSearch->assertSee('Konser Jazz Bandung');
    $responseSearch->assertDontSee('Teater Shakespeare');

    // 3. Verify category filter works
    $responseFilter = $this->actingAs($admin)->get('/admin/events?kategori_id=' . $kategori2->id);
    $responseFilter->assertSee('Teater Shakespeare');
    $responseFilter->assertDontSee('Konser Jazz Bandung');

    // 4. Verify sort works (desc)
    $responseSort = $this->actingAs($admin)->get('/admin/events?sort=desc');
    $responseSort->assertOk();
    
    $data = $responseSort->viewData('events');
    expect($data->first()->id)->toBe($event2->id);
});

test('admin can edit event and update tickets', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori = Kategori::create(['nama' => 'Musik']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Event Lama',
        'lokasi' => 'Surabaya',
        'tanggal_waktu' => now()->addDays(3),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi'
    ]);

    $ticket = $event->tikets()->create([
        'tipe' => 'reguler',
        'harga' => 50000,
        'stok' => 100
    ]);

    // 1. Verify edit view loads pre-populated data
    $response = $this->actingAs($admin)->get("/admin/events/{$event->id}/edit");
    $response->assertOk();
    $response->assertSee('Event Lama');
    $response->assertSee('50000');

    // 2. Update event data and add a new ticket
    $responseUpdate = $this->actingAs($admin)->put("/admin/events/{$event->id}", [
        'judul' => 'Event Baru',
        'kategori_id' => $kategori->id,
        'lokasi' => 'Surabaya Baru',
        'tanggal_waktu' => now()->addDays(4)->format('Y-m-d H:i:s'),
        'deskripsi' => 'Deskripsi Baru',
        'tikets' => [
            ['id' => $ticket->id, 'tipe' => 'reguler', 'harga' => 60000, 'stok' => 90], // updated
            ['tipe' => 'premium', 'harga' => 200000, 'stok' => 20] // new
        ]
    ]);

    $responseUpdate->assertRedirect('/admin/events');
    $responseUpdate->assertSessionHas('success', 'Event berhasil diperbarui.');

    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'judul' => 'Event Baru',
        'lokasi' => 'Surabaya Baru',
    ]);

    $event->refresh();
    expect($event->tikets)->toHaveCount(2);
    expect($event->tikets()->where('tipe', 'premium')->first()->harga)->toEqual(200000);
});

test('admin can delete event without sales', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori = Kategori::create(['nama' => 'Musik']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Event Hapus',
        'lokasi' => 'Surabaya',
        'tanggal_waktu' => now()->addDays(3),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi'
    ]);

    $response = $this->actingAs($admin)->delete("/admin/events/{$event->id}");
    $response->assertRedirect('/admin/events');
    $response->assertSessionHas('success', 'Event berhasil dihapus.');

    $this->assertDatabaseMissing('events', ['id' => $event->id]);
});

test('admin cannot delete event with sales', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori = Kategori::create(['nama' => 'Musik']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Event Terjual',
        'lokasi' => 'Surabaya',
        'tanggal_waktu' => now()->addDays(3),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi'
    ]);

    // Simulate order
    $order = Order::create([
        'user_id' => $admin->id,
        'event_id' => $event->id,
        'order_date' => now(),
        'total_harga' => 100000
    ]);

    // Try to delete event
    $response = $this->actingAs($admin)->from('/admin/events')->delete("/admin/events/{$event->id}");
    $response->assertRedirect('/admin/events');
    $response->assertSessionHas('error', 'Event tidak dapat dihapus karena sudah memiliki penjualan.');

    $this->assertDatabaseHas('events', ['id' => $event->id]);
});

test('admin can clone event with tickets', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);
    $admin->role = 'admin';
    $admin->save();

    $kategori = Kategori::create(['nama' => 'Musik']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $kategori->id,
        'judul' => 'Event Asli',
        'lokasi' => 'Bandung',
        'tanggal_waktu' => now()->addDays(3),
        'gambar' => 'konser.jpg',
        'deskripsi' => 'Deskripsi Asli'
    ]);

    $event->tikets()->create([
        'tipe' => 'reguler',
        'harga' => 50000,
        'stok' => 100
    ]);

    $response = $this->actingAs($admin)->post("/admin/events/{$event->id}/clone");
    $response->assertRedirect('/admin/events');
    $response->assertSessionHas('success', 'Event berhasil diduplikat.');

    $this->assertDatabaseHas('events', [
        'judul' => 'Event Asli (Copy)',
        'lokasi' => 'Bandung'
    ]);

    $clonedEvent = Event::where('judul', 'Event Asli (Copy)')->first();
    expect($clonedEvent->tikets)->toHaveCount(1);
    expect($clonedEvent->tikets->first()->tipe)->toBe('reguler');
});
