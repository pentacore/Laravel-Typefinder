<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #313: `withTimestamps()` may name the timestamp columns of a pivot. */
final class PivotTimestampNamesTest extends ScratchAppTestCase
{
    public function test_a_pivot_has_only_the_timestamps_the_relation_names(): void
    {
        Schema::create('scratch_member_team', function (Blueprint $table): void {
            $table->integer('member_id');
            $table->integer('team_id');
            $table->timestamp('added_at')->nullable();
            $table->timestamp('changed_at')->nullable();
        });
        $this->write('Models/Team', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { public function members() { return $this->belongsToMany(Member::class, "scratch_member_team")->withPivot("added_at"); } }');
        $this->write('Models/Member', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { public function teams() { return $this->belongsToMany(Team::class, "scratch_member_team")->withTimestamps("added_at", "changed_at"); } }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type ScratchMemberTeamPivot = {
              member_id: number;
              team_id: number;
              added_at: string | null;
              changed_at?: string | null;
            };
            TS, $this->generated('models/ScratchMemberTeamPivot'));
        $this->assertStringContainsString("Required<Pick<ScratchMemberTeamPivot, 'changed_at'>>", $this->generated('models/Member'));
    }

    public function test_a_single_relation_adds_no_other_timestamps(): void
    {
        Schema::create('scratch_member_club', function (Blueprint $table): void {
            $table->integer('member_id');
            $table->integer('club_id');
            $table->timestamp('added_at')->nullable();
        });
        $this->write('Models/Club', 'class __CLASS extends \Illuminate\Database\Eloquent\Model {}');
        $this->write('Models/Member', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { public function clubs() { return $this->belongsToMany(Club::class, "scratch_member_club")->withTimestamps("added_at", false); } }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("  club_id: number;\n  added_at: string | null;\n};", $this->generated('models/ScratchMemberClubPivot'));
    }
}
