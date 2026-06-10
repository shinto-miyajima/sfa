<?php

use App\Models\Project;
use App\Models\ProjectRunningBilling;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('database.default', 'sqlite');
    config()->set('database.connections.sqlite', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);

    DB::purge('sqlite');
    DB::reconnect('sqlite');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('last_name')->nullable();
        $table->string('first_name')->nullable();
        $table->string('email')->nullable();
        $table->string('password')->nullable();
        $table->rememberToken();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('projects', function (Blueprint $table) {
        $table->id();
        $table->string('project_name')->nullable();
        $table->unsignedBigInteger('estimate_money')->nullable();
        $table->date('scheduled_delivery')->nullable();
        $table->date('own_deadline')->nullable();
        $table->date('sales_check_date')->nullable();
        $table->date('delivery_date')->nullable();
        $table->date('billing_date')->nullable();
        $table->unsignedBigInteger('billing_amount')->nullable();
        $table->unsignedTinyInteger('state')->default(0);
        $table->boolean('is_worry')->default(false);
        $table->timestamp('completed_at')->nullable();
        $table->text('note')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('project_running_billings', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('project_id');
        $table->decimal('amount', 10, 0);
        $table->date('billing_month');
        $table->timestamps();
    });
});

function createProjectEditTestUser(): User
{
    return User::query()->create([
        'last_name' => 'Test',
        'first_name' => 'User',
        'email' => 'tester@example.com',
        'password' => 'secret',
    ]);
}

function createProjectForRunningBillingTest(): Project
{
    return Project::query()->create([
        'project_name' => 'Running Billing Test Project',
        'estimate_money' => 100000,
        'scheduled_delivery' => '2026-03-31',
        'own_deadline' => '2026-03-15',
        'state' => 0,
        'is_worry' => 0,
    ]);
}

it('stores a running billing when adding an earlier month after a later month already exists', function () {
    $user = createProjectEditTestUser();
    $project = createProjectForRunningBillingTest();

    ProjectRunningBilling::query()->create([
        'project_id' => $project->id,
        'amount' => 3000,
        'billing_month' => '2026-03-01',
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('order.project_edit', $project))
        ->put(route('order.project_edit_update', $project), [
            'field5_btn' => '1',
            'running_enabled' => '1',
            'running_amounts' => ['2000', '3000'],
            'running_months' => ['2026年2月', '2026年3月'],
        ]);

    $response
        ->assertRedirect(route('order.project_edit', $project))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('project_running_billings', [
        'project_id' => $project->id,
        'amount' => 2000,
        'billing_month' => '2026-02-01',
    ]);

    $this->assertDatabaseHas('project_running_billings', [
        'project_id' => $project->id,
        'amount' => 3000,
        'billing_month' => '2026-03-01',
    ]);

    expect(
        ProjectRunningBilling::query()->where('project_id', $project->id)->count()
    )->toBe(2);
});

it('normalizes running billing month inputs before saving', function (string $runningMonth) {
    $user = createProjectEditTestUser();
    $project = createProjectForRunningBillingTest();

    $response = $this
        ->actingAs($user)
        ->from(route('order.project_edit', $project))
        ->put(route('order.project_edit_update', $project), [
            'field5_btn' => '1',
            'running_enabled' => '1',
            'running_amounts' => ['2500'],
            'running_months' => [$runningMonth],
        ]);

    $response
        ->assertRedirect(route('order.project_edit', $project))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('project_running_billings', [
        'project_id' => $project->id,
        'amount' => 2500,
        'billing_month' => '2026-02-01',
    ]);
})->with([
    'jp month without zero padding' => '2026年2月',
    'jp month with zero padding' => '2026年02月',
    'hyphen month' => '2026-02',
    'full date month' => '2026-02-01',
]);
