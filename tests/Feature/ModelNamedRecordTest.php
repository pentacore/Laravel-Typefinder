<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #315: a type named Record hides the Record<K, V> of TypeScript. */
final class ModelNamedRecordTest extends ScratchAppTestCase
{
    public function test_a_file_with_a_type_named_record_does_not_use_the_global_one(): void
    {
        Schema::create('scratch_records', function (Blueprint $table): void {
            $table->json('meta');
            $table->integer('patient_id');
        });
        $this->write('Models/Record', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_records"; protected $casts = ["meta" => "object"]; }');
        $this->write('Models/Patient', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['meta' => "Record<'a' | 'b', Record<string, number>>", 'patient_id' => "Record<string, { a: 'x>, y'; b: (c: string) => void }>[]"])]
            class Patient extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_records';
                public function records() { return $this->hasMany(Record::class); }
            }
            PHP);
        $this->write('Models/Other', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_records"; protected $casts = ["meta" => "object"]; }');

        app(Generator::class)->generateFull();

        $record = $this->generated('models/Record');
        $this->assertStringContainsString("  meta: { [K in string]: unknown };\n", $record);
        $this->assertStringContainsString("export type RecordCreate = { [K in string]: never };\n", $record);
        $patient = $this->generated('models/Patient');
        $this->assertStringContainsString("  meta: { [K in 'a' | 'b']: { [K in string]: number } };\n", $patient);
        $this->assertStringContainsString("  patient_id: { [K in string]: { a: 'x>, y'; b: (c: string) => void } }[];\n", $patient);
        $this->assertStringContainsString("  records?: Record[];\n", $patient);
        $this->assertStringContainsString("  meta: Record<string, unknown>;\n", $this->generated('models/Other'));
    }
}
