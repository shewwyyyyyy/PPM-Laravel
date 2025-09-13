<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;

class BuildingStructureSeeder extends Seeder
{
    public function run(): void
    {
        $structures = [
            [
                'name' => 'Science Complex',
                'floors' => [
                    [ 'floor_name' => 'Ground Floor', 'rooms' => ['Lobby', 'Security Office', 'First Aid Station'] ],
                    [ 'floor_name' => 'First Floor', 'rooms' => ['Chemistry Lab 1', 'Chemistry Lab 2', 'Preparation Room'] ],
                    [ 'floor_name' => 'Second Floor', 'rooms' => ['Physics Lab 1', 'Physics Lab 2', 'Server Room'] ],
                ]
            ],
            [
                'name' => 'Main Hall',
                'floors' => [
                    [ 'floor_name' => 'Ground Floor', 'rooms' => ['Reception', 'Cafeteria', 'Auditorium'] ],
                    [ 'floor_name' => 'First Floor', 'rooms' => ['Dean Office', 'Registrar', 'Finance Office'] ],
                ]
            ],
            [
                'name' => 'Dormitory A',
                'floors' => [
                    [ 'floor_name' => 'Ground Floor', 'rooms' => ['Dorm A101', 'Dorm A102', 'Dorm A103'] ],
                    [ 'floor_name' => 'First Floor', 'rooms' => ['Dorm A201', 'Dorm A202', 'Dorm A203'] ],
                ]
            ]
        ];

        foreach ($structures as $bData) {
            $building = Building::firstOrCreate(['name' => $bData['name']], []);
            foreach ($bData['floors'] as $fData) {
                $floor = Floor::firstOrCreate([
                    'building_id' => $building->id,
                    'floor_name' => $fData['floor_name'],
                ], []);
                foreach ($fData['rooms'] as $roomName) {
                    Room::firstOrCreate([
                        'floor_id' => $floor->id,
                        'room_name' => $roomName,
                    ], []);
                }
            }
        }
    }
}
