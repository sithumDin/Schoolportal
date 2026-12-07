<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/** Grades 6-13 and a typical Sri Lankan subject list. Admins can edit all of it. */
class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $grades = collect(range(6, 13))->mapWithKeys(fn (int $n) => [
            $n => Grade::firstOrCreate(['number' => $n], ['level' => Grade::levelFor($n)])->id,
        ]);

        $junior = [6, 7, 8, 9];
        $ol = [10, 11];
        $school = [...$junior, ...$ol];
        $al = [12, 13];

        // [code, Sinhala, English, type, basket group, grades]
        $subjects = [
            ['SIN', 'සිංහල', 'Sinhala', 'core', null, $school],
            ['MAT', 'ගණිතය', 'Mathematics', 'core', null, $school],
            ['SCI', 'විද්‍යාව', 'Science', 'core', null, $school],
            ['ENG', 'ඉංග්‍රීසි', 'English', 'core', null, $school],
            ['HIS', 'ඉතිහාසය', 'History', 'core', null, $school],
            ['GEO', 'භූගෝල විද්‍යාව', 'Geography', 'core', null, $junior],
            ['CIV', 'පුරවැසි අධ්‍යාපනය', 'Civic Education', 'core', null, $junior],
            ['TAM', 'දෙවන බස (දෙමළ)', 'Second Language (Tamil)', 'core', null, $junior],
            ['HPE', 'සෞඛ්‍ය හා ශාරීරික අධ්‍යාපනය', 'Health & Physical Education', 'core', null, $junior],
            ['PTS', 'ප්‍රායෝගික හා තාක්ෂණික කුසලතා', 'Practical & Technical Skills', 'core', null, $junior],

            ['BUD', 'බුද්ධ ධර්මය', 'Buddhism', 'religion', null, $school],
            ['HIN', 'හින්දු ධර්මය', 'Hinduism', 'religion', null, $school],
            ['ISL', 'ඉස්ලාම්', 'Islam', 'religion', null, $school],
            ['CAT', 'කතෝලික ධර්මය', 'Catholicism', 'religion', null, $school],
            ['CHR', 'ක්‍රිස්තියානි ධර්මය', 'Christianity', 'religion', null, $school],

            ['ART', 'චිත්‍ර කලාව', 'Art', 'aesthetic', null, $junior],
            ['MUS', 'සංගීතය', 'Music', 'aesthetic', null, $junior],
            ['DAN', 'නර්තනය', 'Dancing', 'aesthetic', null, $junior],
            ['DRA', 'නාට්‍ය හා රංග කලාව', 'Drama & Theatre', 'aesthetic', null, $junior],

            ['BCOM', 'ව්‍යාපාර හා ගිණුම්කරණ අධ්‍යයනය', 'Business & Accounting Studies', 'basket', 1, $ol],
            ['BGEO', 'භූගෝල විද්‍යාව', 'Geography', 'basket', 1, $ol],
            ['BCIV', 'පුරවැසි අධ්‍යාපනය', 'Civic Education', 'basket', 1, $ol],
            ['BTAM', 'දෙවන බස (දෙමළ)', 'Second Language (Tamil)', 'basket', 1, $ol],
            ['BART', 'චිත්‍ර කලාව', 'Art', 'basket', 2, $ol],
            ['BMUS', 'සංගීතය', 'Music', 'basket', 2, $ol],
            ['BDAN', 'නර්තනය', 'Dancing', 'basket', 2, $ol],
            ['BLIT', 'සිංහල සාහිත්‍යය', 'Sinhala Literature', 'basket', 2, $ol],
            ['BICT', 'තොරතුරු හා සන්නිවේදන තාක්ෂණය', 'ICT', 'basket', 3, $ol],
            ['BAGR', 'කෘෂි හා ආහාර තාක්ෂණය', 'Agriculture & Food Technology', 'basket', 3, $ol],
            ['BHEC', 'ගෘහ ආර්ථික විද්‍යාව', 'Home Economics', 'basket', 3, $ol],
            ['BHPE', 'සෞඛ්‍ය හා ශාරීරික අධ්‍යාපනය', 'Health & Physical Education', 'basket', 3, $ol],

            ['CMT', 'සංයුක්ත ගණිතය', 'Combined Mathematics', 'al_subject', null, $al],
            ['PHY', 'භෞතික විද්‍යාව', 'Physics', 'al_subject', null, $al],
            ['CHE', 'රසායන විද්‍යාව', 'Chemistry', 'al_subject', null, $al],
            ['BIO', 'ජීව විද්‍යාව', 'Biology', 'al_subject', null, $al],
            ['ACC', 'ගිණුම්කරණය', 'Accounting', 'al_subject', null, $al],
            ['BST', 'ව්‍යාපාර අධ්‍යයනය', 'Business Studies', 'al_subject', null, $al],
            ['ECO', 'ආර්ථික විද්‍යාව', 'Economics', 'al_subject', null, $al],
            ['POL', 'දේශපාලන විද්‍යාව', 'Political Science', 'al_subject', null, $al],
            ['LOG', 'තර්ක ශාස්ත්‍රය හා විද්‍යාත්මක ක්‍රමය', 'Logic & Scientific Method', 'al_subject', null, $al],
            ['ASIN', 'සිංහල', 'Sinhala', 'al_subject', null, $al],
            ['AGEO', 'භූගෝල විද්‍යාව', 'Geography', 'al_subject', null, $al],
            ['AICT', 'තොරතුරු හා සන්නිවේදන තාක්ෂණය', 'ICT', 'al_subject', null, $al],
            ['ET', 'ඉංජිනේරු තාක්ෂණවේදය', 'Engineering Technology', 'al_subject', null, $al],
            ['SFT', 'තාක්ෂණවේදය සඳහා විද්‍යාව', 'Science for Technology', 'al_subject', null, $al],

            ['GEN', 'සාමාන්‍ය ඉංග්‍රීසි', 'General English', 'al_common', null, $al],
            ['GIT', 'සාමාන්‍ය තොරතුරු තාක්ෂණය', 'General IT (GIT)', 'al_common', null, $al],
            ['CGT', 'පොදු සාමාන්‍ය පරීක්ෂණය', 'Common General Test', 'al_common', null, $al],
        ];

        foreach ($subjects as $order => [$code, $si, $en, $type, $basket, $forGrades]) {
            $subject = Subject::updateOrCreate(['code' => $code], [
                'name_si' => $si,
                'name_en' => $en,
                'type' => $type,
                'basket_group' => $basket,
                'display_order' => ($order + 1) * 10,
            ]);
            $subject->grades()->sync($grades->only($forGrades)->values()->all());
        }
    }
}
