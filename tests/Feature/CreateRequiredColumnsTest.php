<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #314: a column that nothing fills in belongs in the Create type. */
final class CreateRequiredColumnsTest extends ScratchAppTestCase
{
    public function test_a_model_without_timestamps_needs_its_created_at(): void
    {
        $this->table();
        $this->write('Models/Log', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_logs"; public $timestamps = false; protected $fillable = ["msg", "created_at"]; }');
        $this->write('Models/Stamped', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_logs"; protected $fillable = ["msg", "created_at"]; }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("export type LogCreate = {\n  msg: string;\n  created_at: string;\n};", $this->generated('models/Log'));
        $this->assertStringContainsString("export type StampedCreate = {\n  msg: string;\n};", $this->generated('models/Stamped'));
    }

    public function test_a_fillable_key_that_nothing_generates_is_in_create_only(): void
    {
        $this->table();
        $this->write('Models/Currency', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_logs"; protected $primaryKey = "code"; public $incrementing = false; protected $keyType = "string"; protected $fillable = ["code", "msg"]; }');
        $this->write('Models/Guarded', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_logs"; protected $primaryKey = "code"; public $incrementing = false; protected $guarded = ["created_at"]; }');
        $this->write('Models/Uuid', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { use \Illuminate\Database\Eloquent\Concerns\HasUuids; protected $table = "scratch_logs"; protected $primaryKey = "code"; protected $fillable = ["code", "msg"]; }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("export type CurrencyCreate = {\n  code: string;\n  msg: string;\n};\n\nexport type CurrencyUpdate = {\n  msg?: string;\n};", $this->generated('models/Currency'));
        $this->assertStringContainsString("export type GuardedCreate = {\n  msg: string;\n};", $this->generated('models/Guarded'));
        $this->assertStringContainsString("export type UuidCreate = {\n  msg: string;\n};", $this->generated('models/Uuid'));
    }

    private function table(): void
    {
        Schema::create('scratch_logs', function (Blueprint $table): void {
            $table->string('code')->primary();
            $table->string('msg');
            $table->timestamp('created_at');
        });
    }
}
