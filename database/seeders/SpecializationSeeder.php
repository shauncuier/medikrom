<?php

namespace Database\Seeders;

use App\Domain\Doctors\Models\Specialization;
use Illuminate\Database\Seeder;

/**
 * The fixed specialty list doctors pick from. Idempotent (keyed by slug), and run by the
 * create_specializations_tables migration, so every environment has it. Slugs are stable: never
 * rename one. Bangla names are a first draft awaiting native review.
 */
class SpecializationSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string}> slug => [English, Bangla] */
    public const LIST = [
        'general_practice' => ['General practice', 'সাধারণ চিকিৎসা'],
        'medicine' => ['Medicine', 'মেডিসিন'],
        'cardiology' => ['Cardiology', 'হৃদরোগ'],
        'paediatrics' => ['Paediatrics', 'শিশু রোগ'],
        'gynaecology_obstetrics' => ['Gynaecology & Obstetrics', 'স্ত্রীরোগ ও প্রসূতি'],
        'orthopaedics' => ['Orthopaedics', 'হাড় ও জোড়া'],
        'dermatology' => ['Dermatology & Venereology', 'চর্ম ও যৌন রোগ'],
        'ent' => ['ENT', 'নাক, কান ও গলা'],
        'ophthalmology' => ['Ophthalmology', 'চক্ষু রোগ'],
        'neurology' => ['Neurology', 'স্নায়ু রোগ'],
        'psychiatry' => ['Psychiatry', 'মানসিক রোগ'],
        'gastroenterology' => ['Gastroenterology', 'পরিপাকতন্ত্রের রোগ'],
        'hepatology' => ['Hepatology', 'লিভার রোগ'],
        'nephrology' => ['Nephrology', 'কিডনি রোগ'],
        'urology' => ['Urology', 'মূত্রতন্ত্রের রোগ'],
        'endocrinology' => ['Endocrinology & Diabetes', 'ডায়াবেটিস ও হরমোন'],
        'respiratory' => ['Respiratory medicine', 'বক্ষব্যাধি'],
        'oncology' => ['Oncology', 'ক্যান্সার রোগ'],
        'haematology' => ['Haematology', 'রক্ত রোগ'],
        'rheumatology' => ['Rheumatology', 'বাত রোগ'],
        'physical_medicine' => ['Physical medicine', 'ফিজিক্যাল মেডিসিন'],
        'general_surgery' => ['General surgery', 'জেনারেল সার্জারি'],
        'neurosurgery' => ['Neurosurgery', 'নিউরোসার্জারি'],
        'dentistry' => ['Dentistry', 'দন্ত রোগ'],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::LIST as $slug => [$english, $bangla]) {
            Specialization::query()->updateOrCreate(
                ['slug' => $slug],
                ['name_en' => $english, 'name_bn' => $bangla, 'sort_order' => $order += 10],
            );
        }
    }
}
