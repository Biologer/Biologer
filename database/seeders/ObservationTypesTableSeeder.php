<?php

namespace Database\Seeders;

use App\ObservationType;
use Illuminate\Database\Seeder;

class ObservationTypesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ObservationType::firstOrCreate(['slug' => 'observed'])->update([
            'bs' => ['name' => 'Opaženo'],
            'en' => ['name' => 'Observed'],
            'hr' => ['name' => 'Opaženo'],
            'sr' => ['name' => 'Посматрано'],
            'sr-Latn' => ['name' => 'Posmatrano'],
            'me' => ['name' => 'Posmatrano'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'photographed'])->update([
            'bs' => ['name' => 'Fotografisano'],
            'en' => ['name' => 'Photographed'],
            'hr' => ['name' => 'Fotografirano'],
            'sr' => ['name' => 'Фотографисано'],
            'sr-Latn' => ['name' => 'Fotografisano'],
            'me' => ['name' => 'Fotografisano'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'call'])->update([
            'bs' => ['name' => 'Oglašavanje'],
            'en' => ['name' => 'Call'],
            'hr' => ['name' => 'Glasanje'],
            'sr' => ['name' => 'Оглашавање'],
            'sr-Latn' => ['name' => 'Oglašavanje'],
            'me' => ['name' => 'Oglašavanje'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'exuviae'])->update([
            'bs' => ['name' => 'Svlak'],
            'en' => ['name' => 'Exuviae'],
            'hr' => ['name' => 'Svlak'],
            'sr' => ['name' => 'Егзувија'],
            'sr-Latn' => ['name' => 'Egzuvija'],
            'me' => ['name' => 'Egzuvija'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'animal_trail'])->update([
            'bs' => ['name' => 'Trag'],
            'en' => ['name' => 'Animal trail'],
            'hr' => ['name' => 'Trag'],
            'sr' => ['name' => 'Траг'],
            'sr-Latn' => ['name' => 'Trag'],
            'me' => ['name' => 'Trag'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'animal_den'])->update([
            'bs' => ['name' => 'Brlog'],
            'en' => ['name' => 'Animal den'],
            'hr' => ['name' => 'Brlog'],
            'sr' => ['name' => 'Брлог'],
            'sr-Latn' => ['name' => 'Brlog'],
            'me' => ['name' => 'Brlog'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'excrement'])->update([
            'bs' => ['name' => 'Izmet'],
            'en' => ['name' => 'Excrement'],
            'hr' => ['name' => 'Izmet'],
            'sr' => ['name' => 'Измет'],
            'sr-Latn' => ['name' => 'Izmet'],
            'me' => ['name' => 'Izmet'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'microscopy'])->update([
            'bs' => ['name' => 'Mikroskopija'],
            'en' => ['name' => 'Microscopy'],
            'hr' => ['name' => 'Mikroskopija'],
            'sr' => ['name' => 'Микроскопија'],
            'sr-Latn' => ['name' => 'Mikroskopija'],
            'me' => ['name' => 'Mikroskopija'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'microphotography'])->update([
            'bs' => ['name' => 'Mikrofotografija'],
            'en' => ['name' => 'Microphotography'],
            'hr' => ['name' => 'Mikrofotografija'],
            'sr' => ['name' => 'Микрофотографија'],
            'sr-Latn' => ['name' => 'Mikrofotografija'],
            'me' => ['name' => 'Mikrofotografija'],
        ]);

        ObservationType::firstOrCreate(['slug' => 'dna'])->update([
            'bs' => ['name' => 'DNK'],
            'en' => ['name' => 'DNA'],
            'hr' => ['name' => 'DNK'],
            'sr' => ['name' => 'ДНК'],
            'sr-Latn' => ['name' => 'DNK'],
            'me' => ['name' => 'DNK'],
        ]);
    }
}
