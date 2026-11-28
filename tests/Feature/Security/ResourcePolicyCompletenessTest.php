<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Tests\TestCase;

final class ResourcePolicyCompletenessTest extends TestCase
{
    private const REQUIRED_ABILITIES = [
        'viewAny',
        'view',
        'create',
        'update',
        'delete',
        'deleteAny',
        'restore',
        'restoreAny',
        'forceDelete',
        'forceDeleteAny',
    ];

    #[DataProvider('panelIds')]
    public function test_panel_uses_strict_authorization_and_all_resources_have_complete_policies(string $panelId): void
    {
        $panel = app('filament')->getPanel($panelId);

        $this->assertTrue($panel->isAuthorizationStrict(), "Panel [{$panelId}] must use strict authorization.");

        foreach ($panel->getResources() as $resource) {
            $model = $resource::getModel();
            $this->assertPolicyComplete($resource, $model);

            foreach ($resource::getRelations() as $relationManager) {
                $relationshipProperty = (new ReflectionClass($relationManager))->getProperty('relationship');
                $relationshipName = $relationshipProperty->getValue();
                $record = new $model;
                $relatedModel = get_class($record->{$relationshipName}()->getRelated());

                $this->assertPolicyComplete($relationManager, $relatedModel);
            }
        }
    }

    private function assertPolicyComplete(string $component, string $model): void
    {
        $policy = Gate::getPolicyFor($model);

        $this->assertNotNull($policy, "Component [{$component}] has no policy for model [{$model}].");

        $policyClass = $policy::class;

        foreach (self::REQUIRED_ABILITIES as $ability) {
            $this->assertTrue(
                method_exists($policy, $ability),
                "Component [{$component}] policy [{$policyClass}] is missing [{$ability}()].",
            );
        }
    }

    public static function panelIds(): array
    {
        return [
            'tenant panel' => ['admin'],
            'superadmin panel' => ['superadmin'],
        ];
    }
}
