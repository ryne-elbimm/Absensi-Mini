<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Kasir', 'description' => 'Pelayanan transaksi pembayaran pelanggan'],
            ['name' => 'Pramuniaga', 'description' => 'Pelayanan pelanggan dan penataan rak toko'],
            ['name' => 'Gudang', 'description' => 'Penerimaan dan penyimpanan barang masuk'],
            ['name' => 'Pengelola Stok', 'description' => 'Pencatatan dan pemeriksaan persediaan barang'],
            ['name' => 'Kebersihan', 'description' => 'Pemeliharaan kebersihan area toko'],
        ];

        foreach ($departments as $department) {
            Department::query()->updateOrCreate(
                ['name' => $department['name']],
                ['description' => $department['description'], 'is_active' => true]
            );
        }
    }
}
