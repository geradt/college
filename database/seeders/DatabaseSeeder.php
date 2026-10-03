<?php

namespace Database\Seeders;

use App\Models\HighSchool;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        // The demo student from the design: sign in with
        // maya.delgado@example.com / password
        $maya = User::factory()->create([
            'name' => 'Maya Delgado',
            'email' => 'maya.delgado@example.com',
            'high_school_id' => HighSchool::where('name', 'Riverview High School')->value('id'),
            'grad_year' => '2028',
            'plan_degree_id' => 'nursing-bsn',
            'plan_done' => ['visit' => true, 'bright' => false],
            'notify' => ['deadlines' => true, 'openhouse' => true, 'digest' => false],
        ]);

        foreach (['uf', 'usf', 'valencia', 'um'] as $id) {
            $maya->savedColleges()->attach($id);
        }
        foreach (['nursing-bsn', 'nursing-asn', 'cs', 'radtech', 'socialwork', 'denthyg', 'busadmin'] as $id) {
            $maya->savedDegrees()->attach($id);
        }
    }
}
