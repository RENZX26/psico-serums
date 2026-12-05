<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserAnswer;
use App\Support\ProgressAnalytics;
use App\Support\StudyPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    /** Responde $n veces preguntas del tema, acertando $correct de ellas. */
    private function answerMany(User $user, Topic $topic, int $n, int $correct): void
    {
        for ($i = 0; $i < $n; $i++) {
            $q = $this->makeQuestion($topic, 'A');
            $label = $i < $correct ? 'A' : 'B';
            $this->actingAs($user)->post(route('practice.answer', $q->uuid), ['alternative_id' => $q->alternatives->firstWhere('label', $label)->id]);
        }
    }

    public function test_stats_page_renders_for_every_period_including_empty_users(): void
    {
        [, $topic] = $this->makeCatalog();
        $empty = User::factory()->create();
        foreach (array_keys(ProgressAnalytics::PERIODS) as $period) {
            $this->actingAs($empty)->get(route('stats', ['periodo' => $period]))->assertOk()->assertSee('Mi progreso');
        }

        $user = User::factory()->create();
        $this->answerMany($user, $topic, 6, 4);
        foreach (array_keys(ProgressAnalytics::PERIODS) as $period) {
            $this->actingAs($user)->get(route('stats', ['periodo' => $period]))->assertOk()->assertSee('Rendimiento por área')->assertSee('Salud mental');
        }
        // Período inválido usa el valor por defecto.
        $this->actingAs($user)->get(route('stats', ['periodo' => 'xyz']))->assertOk();
    }

    public function test_kpis_distinguish_new_and_repeated_answers_and_compare_periods(): void
    {
        [, $topic] = $this->makeCatalog();
        $user = User::factory()->create();
        $q = $this->makeQuestion($topic, 'A');
        $right = $q->alternatives->firstWhere('label', 'A')->id;
        $wrong = $q->alternatives->firstWhere('label', 'B')->id;

        // Período anterior: 1 respuesta incorrecta hace 10 días.
        $this->travel(-10)->days();
        $this->actingAs($user)->post(route('practice.answer', $q->uuid), ['alternative_id' => $wrong]);
        $this->travelBack();

        // Período actual: 2 repasos correctos.
        $this->actingAs($user)->post(route('practice.answer', $q->uuid), ['alternative_id' => $right]);
        $this->actingAs($user)->post(route('practice.answer', $q->uuid), ['alternative_id' => $right]);

        $k = (new ProgressAnalytics($user, '7'))->kpis();
        $this->assertSame(2, $k['current']['answered']);
        $this->assertSame(0, $k['current']['new']);
        $this->assertSame(2, $k['current']['repeated']);
        $this->assertSame(100, $k['current']['accuracy']);
        $this->assertSame(1, $k['previous']['answered']);
        $this->assertSame(0, $k['previous']['accuracy']);

        $all = (new ProgressAnalytics($user, 'todo'))->kpis();
        $this->assertSame(3, $all['current']['answered']);
        $this->assertSame(1, $all['current']['new']);
        $this->assertNull($all['previous']);
    }

    public function test_timeline_buckets_answers_by_day(): void
    {
        [, $topic] = $this->makeCatalog();
        $user = User::factory()->create();
        $this->answerMany($user, $topic, 3, 2);

        $timeline = (new ProgressAnalytics($user, '7'))->timeline();
        $this->assertCount(7, $timeline);
        $today = $timeline->last();
        $this->assertSame(3, $today->answered);
        $this->assertSame(2, $today->correct);
        $this->assertSame(67, $today->accuracy);
        $this->assertSame(0, $timeline->first()->answered);
    }

    public function test_weak_areas_and_topics_are_detected(): void
    {
        [$area, $topic] = $this->makeCatalog();
        $other = Area::create(['name' => 'Psicología clínica', 'slug' => 'psicologia-clinica']);
        $goodTopic = Topic::create(['area_id' => $other->id, 'name' => 'Psicopatología', 'slug' => 'psicopatologia']);
        $user = User::factory()->create();

        $this->answerMany($user, $topic, 10, 3);     // 30 % → débil
        $this->answerMany($user, $goodTopic, 10, 9); // 90 %

        $a = new ProgressAnalytics($user, 'todo');
        $byArea = $a->byArea()->keyBy(fn ($r) => $r->area->name);
        $this->assertTrue($byArea['Salud mental']->weak);
        $this->assertSame(30, $byArea['Salud mental']->accuracy);
        $this->assertFalse($byArea['Psicología clínica']->weak);
        $this->assertSame(100, $byArea['Salud mental']->coverage);

        $weak = $a->weakTopics();
        $this->assertSame('Normativa', $weak->first()->topic->name);
        $this->assertSame(7, $weak->first()->errors);

        $this->actingAs($user)->get(route('stats', ['periodo' => 'todo']))->assertSee('⚠ Débil')->assertSee('Normativa');
    }

    public function test_weekly_goal_compliance_and_streak(): void
    {
        [, $topic] = $this->makeCatalog();
        $user = User::factory()->create(['weekly_goal' => 2]);

        $this->travel(-14)->days();
        $this->answerMany($user, $topic, 2, 2);
        $this->travelBack();
        $this->travel(-7)->days();
        $this->answerMany($user, $topic, 3, 1);
        $this->travelBack();
        $this->answerMany($user, $topic, 1, 1);

        $a = new ProgressAnalytics($user, '30');
        $weeks = $a->weeklyGoals(4);
        $this->assertCount(4, $weeks);
        $this->assertSame([0, 2, 3, 1], $weeks->pluck('count')->all());
        $this->assertSame([false, true, true, false], $weeks->pluck('met')->all());
        // La semana en curso aún no cumple, pero no rompe la racha.
        $this->assertSame(2, $a->goalStreak($weeks));
    }

    public function test_study_plan_recommends_with_reasons_and_tracks_progress(): void
    {
        [$area, $topic] = $this->makeCatalog();
        Topic::create(['area_id' => $area->id, 'name' => 'Otro', 'slug' => 'otro']);
        $unpracticed = Area::create(['name' => 'Ética y ejercicio profesional', 'slug' => 'etica']);
        $unTopic = Topic::create(['area_id' => $unpracticed->id, 'name' => 'Código', 'slug' => 'codigo']);
        $this->makeQuestion($unTopic);
        $user = User::factory()->create(['weekly_goal' => 500]);

        $this->answerMany($user, $topic, 10, 3);

        $recs = (new StudyPlanner($user))->recommendations()->keyBy('key');

        $this->assertTrue($recs->has('area-'.$area->id));
        $this->assertStringContainsString('30 %', $recs['area-'.$area->id]->reason);
        $this->assertSame(10, $recs['area-'.$area->id]->done, 'Cuenta lo practicado esta semana en el área');
        $this->assertTrue($recs->has('topic-'.$topic->id));
        $this->assertTrue($recs->has('notebook'));
        $this->assertStringContainsString('7 preguntas falladas', $recs['notebook']->reason);
        $this->assertTrue($recs->has('explore-'.$unpracticed->id));

        $this->actingAs($user)->get(route('plan.index'))->assertOk()
            ->assertSee('Refuerza Salud mental')
            ->assertSee('Por qué:')
            ->assertSee('Explora Ética y ejercicio profesional');

        $this->actingAs($user)->get('/inicio')->assertOk()->assertSee('Tu plan para esta semana');
    }

    public function test_goal_can_be_applied_and_exam_pace_is_calculated(): void
    {
        [, $topic] = $this->makeCatalog();
        foreach (range(1, 20) as $i) {
            $this->makeQuestion($topic);
        }
        $user = User::factory()->create(['weekly_goal' => 50, 'study_days' => 5]);

        $this->actingAs($user)->post(route('plan.goal'), ['weekly_goal' => 70])->assertSessionHas('success');
        $this->assertSame(70, $user->fresh()->weekly_goal);
        $this->actingAs($user)->post(route('plan.goal'), ['weekly_goal' => 1])->assertSessionHasErrors('weekly_goal');

        $this->actingAs($user)->put('/perfil', [
            'name' => $user->name, 'email' => $user->email, 'weekly_goal' => 70,
            'exam_date' => now()->addDays(14)->toDateString(), 'study_days' => 5,
        ])->assertSessionHasNoErrors();

        $pace = (new StudyPlanner($user->fresh()))->examPace();
        $this->assertSame(14, $pace['days']);
        $this->assertSame(2, $pace['weeks']);
        $this->assertSame(20, $pace['unseen']);
        $this->assertSame(10, $pace['per_week']);
        $this->assertSame(2, $pace['per_day']);

        $this->actingAs($user)->get(route('plan.index'))->assertSee('14')->assertSee('10 por semana');

        $this->actingAs($user)->put('/perfil', ['name' => $user->name, 'email' => $user->email, 'weekly_goal' => 70, 'exam_date' => now()->subDay()->toDateString()])
            ->assertSessionHasErrors('exam_date');
    }

    public function test_admin_dashboard_shows_area_performance(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->answerMany(User::factory()->create(), $topic, 3, 1);

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
            ->assertSee('Rendimiento de los estudiantes por área')
            ->assertSee('33 %');
    }
}
