<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Pentacore\Typefinder\Extractors\RequestExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Tests\Fixtures\Enums\Issue117Priority;
use Tests\Fixtures\RuleTypeRequests\ConfirmedRequest;
use Tests\Fixtures\RuleTypeRequests\NestedShapesRequest;
use Tests\Fixtures\RuleTypeRequests\OtherWarningRequest;
use Tests\Fixtures\RuleTypeRequests\OverriddenKeysRequest;
use Tests\Fixtures\RuleTypeRequests\RouteBranchRequest;
use Tests\Fixtures\RuleTypeRequests\RuleArgumentBranchRequest;
use Tests\Fixtures\RuleTypeRequests\RuleNarrowingBranchRequest;
use Tests\Fixtures\RuleTypeRequests\TypedParameterRequest;
use Tests\TestCase;

/**
 * Request shapes: confirmation keys (#154, #162), nullable items and
 * `array:a,b` keys (#189, #190, #191), override keys (#144) and a `rules()`
 * that branches on request state (#194).
 */
final class RequestShapesTest extends TestCase
{
    /** The enums a rule may name: they get a generated type. */
    private const array ENUMS = [
        ['name' => 'PostStatus', 'fqcn' => PostStatus::class],
        ['name' => 'Issue117Priority', 'fqcn' => Issue117Priority::class],
    ];

    public function test_confirmation_keys_follow_the_confirmed_key(): void
    {
        $this->assertRendered(ConfirmedRequest::class, <<<'TS'
            export type ConfirmedRequest = {
              pin: string;
              user: {
                email: string;
                email_confirmation: string;
              };
              code: string;
              pw?: string | null;
              own: string;
              own_confirmation?: string;
              pin_repeat: string;
              code_confirmation: string;
              pw_confirmation?: string | null;
            };

            export type ConfirmedRequestQuery = {
              secret: string;
              secret_confirmation: string;
            };

            TS);
    }

    public function test_nullable_items_and_allowed_keys(): void
    {
        $this->assertRendered(NestedShapesRequest::class, <<<'TS'
            import type { PostStatus } from '../enums';

            export type NestedShapesRequest = {
              tags: (string | null)[] | Record<string, string | null>;
              states?: (PostStatus | null)[] | Record<string, PostStatus | null>;
              objs: ({
                a: string;
              } | null)[] | Record<string, {
                a: string;
              } | null>;
              grid?: ({
                v?: number;
              } | null)[][] | Record<string, ({
                v?: number;
              } | null)[]>;
              g: {
                anime?: {
                  notes: string;
                };
                tv?: {
                  notes: string;
                };
                movie?: {
                  notes: string;
                };
              };
              l: {
                anime?: string[] | Record<string, string> | null;
                tv: string[] | Record<string, string>;
              };
              pick: {
                provider: string;
                model?: unknown;
              };
            };

            TS);
    }

    public function test_nullable_items_of_an_extracted_nested_type(): void
    {
        $output = new TypeScriptRenderer()->renderRequest(new RequestExtractor()->extract(NestedShapesRequest::class), self::ENUMS, true);

        $this->assertStringContainsString('  objs: (NestedShapesRequestObjs | null)[] | Record<string, NestedShapesRequestObjs | null>;', $output);
        $this->assertStringContainsString('  grid?: (NestedShapesRequestGrid | null)[][] | Record<string, (NestedShapesRequestGrid | null)[]>;', $output);
    }

    public function test_overrides_add_keys_and_reach_nested_keys(): void
    {
        $this->assertRendered(OverriddenKeysRequest::class, <<<'TS'
            export type OverriddenKeysRequest = {
              user?: {
                name?: Foo;
              };
              lines: {
                qty: number;
                sku: Sku;
              }[] | Record<string, {
                qty: number;
                sku: Sku;
              }>;
              extra: string;
              meta: {
                source: 'web' | 'api';
              };
            };

            TS);
    }

    public function test_rules_branching_on_request_state_warns(): void
    {
        $result = new RequestExtractor()->extract(RouteBranchRequest::class);

        $this->assertSame(
            ['RouteBranchRequest: rules() branches on request state (request(), $this->route()), so the type follows the branch taken with no route, user or input bound; declare the fields with #[TypefinderOverrides] (a key ending in \'?\' is optional) if that is not the branch to type, which also silences this warning'],
            $result['warnings'],
        );
    }

    public function test_a_branch_that_only_configures_a_rule_object_does_not_warn(): void
    {
        $this->assertSame([], new RequestExtractor()->extract(RuleArgumentBranchRequest::class)['warnings'] ?? []);
    }

    public function test_a_branch_in_rule_arguments_that_shape_the_type_warns(): void
    {
        $this->assertSame(
            ['RuleNarrowingBranchRequest: rules() branches on request state ($this->has(), $this->user(), $this->isMethod()), so the type follows the branch taken with no route, user or input bound; declare the fields with #[TypefinderOverrides] (a key ending in \'?\' is optional) if that is not the branch to type, which also silences this warning'],
            new RequestExtractor()->extract(RuleNarrowingBranchRequest::class)['warnings'],
        );
    }

    public function test_a_user_or_route_value_passed_to_a_typed_parameter_is_null(): void
    {
        $this->assertRendered(TypedParameterRequest::class, <<<'TS'
            export type TypedParameterRequest = {
              name: string;
              email: string;
              title: string;
            };

            TS);
    }

    public function test_another_warning_with_no_user_still_fails_the_request(): void
    {
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Undefined array key "first"');

        new RequestExtractor()->extract(OtherWarningRequest::class);
    }

    /**
     * @param  class-string<FormRequest>  $request
     */
    private function assertRendered(string $request, string $expected): void
    {
        $output = new TypeScriptRenderer()->renderRequest(new RequestExtractor()->extract($request), self::ENUMS);

        $this->assertSame($expected, ltrim(str_replace(TypeScriptRenderer::FILE_HEADER, '', $output)));
    }
}
