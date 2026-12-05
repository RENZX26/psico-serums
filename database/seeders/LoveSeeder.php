<?php

namespace Database\Seeders;

use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\Reward;
use Illuminate\Database\Seeder;

/**
 * Ejemplos para el espacio «Para ti». Son un punto de partida:
 * edítalos o reemplázalos por tus propias palabras desde el panel (Para ella 💗).
 * Solo se cargan si todavía no hay contenido.
 */
class LoveSeeder extends Seeder
{
    public function run(): void
    {
        if (! LoveNote::exists()) {
            foreach ($this->notes() as $trigger => $messages) {
                foreach ($messages as $message) {
                    LoveNote::create(['trigger' => $trigger, 'message' => $message, 'is_active' => true]);
                }
            }
        }

        if (! Letter::exists()) {
            foreach ($this->letters() as $i => [$title, $milestone, $color, $body]) {
                Letter::create(['title' => $title, 'unlock_milestone' => $milestone, 'color' => $color, 'body' => $body, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }

        if (! Reward::exists()) {
            foreach ($this->rewards() as $i => [$emoji, $title, $description, $milestone]) {
                Reward::create(['emoji' => $emoji, 'title' => $title, 'description' => $description, 'unlock_milestone' => $milestone, 'sort_order' => $i + 1, 'is_active' => true]);
            }
        }
    }

    private function notes(): array
    {
        return [
            'bienvenida' => [
                "Hoy también estoy contigo, aunque no me veas. Vamos con todo.",
                "Qué bueno verte por aquí. Una pregunta a la vez, ¿ya?",
                "Cada vez que entras aquí me haces sentir orgulloso. Te quiero.",
                "Respira, sonríe y empecemos. Tú puedes con esto y con mucho más.",
            ],
            'animo' => [
                "Equivocarte también es aprender. Cada error de hoy es un acierto en el examen.",
                "Tranquila, amor. Lee la explicación con calma: lo vas a entender.",
                "No te desanimes. Nadie se sabe todo a la primera, y tú estás avanzando.",
                "Si hoy cuesta, haz una pausa, toma agua y vuelve. Aquí te espero.",
            ],
            'logro' => [
                "¡Mírate! Sabía que lo ibas a lograr. Estoy feliz por ti.",
                "Otro paso más cerca de tu meta. Me encanta verte crecer.",
                "Lo hiciste increíble. Te mereces un abrazo enorme (te lo debo).",
                "Tu esfuerzo se nota. Gracias por no rendirte.",
            ],
            'noche' => [
                "Ya es tarde, mi amor. Lo que aprendiste hoy se queda; ahora descansa.",
                "Tu cerebro también necesita dormir para recordar. Mañana seguimos juntos.",
                "Me encanta tu dedicación, pero me importas más tú. A dormir 💤",
            ],
            'general' => [
                "Pensé en ti y quise dejarte esto: te admiro mucho.",
                "Cuando dudes, recuerda todo lo que ya avanzaste.",
                "Eres más fuerte e inteligente de lo que crees.",
            ],
        ];
    }

    /** [título, logro que la desbloquea (null = libre), color, cuerpo] */
    private function letters(): array
    {
        return [
            ['Ábrela cuando estés cansada', null, 'lila',
                "Si estás leyendo esto, seguro hoy fue un día pesado.\n\nQuiero que sepas que está bien cansarse. No tienes que poder con todo hoy. Cierra los ojos un ratito, respira profundo y recuerda por qué empezaste.\n\nYo creo en ti incluso en los días en que tú no. Descansa, que mañana lo intentamos otra vez, juntos."],
            ['Ábrela cuando dudes de ti', null, 'azul',
                "Hola, mi amor.\n\nSé que a veces aparece esa vocecita que dice que no vas a poder. No le hagas caso.\n\nYo te he visto esforzarte, aprender, levantarte. Eres capaz, eres inteligente y eres valiente. Y no lo digo porque te quiero: lo digo porque es verdad."],
            ['Ábrela cuando me extrañes', null, 'rosa',
                "Yo también te extraño.\n\nPero mira: cada pregunta que resuelves aquí la escribí pensando en acompañarte. Así que, de alguna forma, estoy ahí contigo, a tu lado, mientras estudias.\n\nCuando termines, me cuentas cómo te fue. Te quiero muchísimo."],
            ['Tu primer paso', 'primera_pregunta', 'turquesa',
                "¡Empezaste!\n\nEl primer paso siempre es el más difícil, y ya lo diste. Estoy muy orgulloso de ti.\n\nEste camino es tuyo, pero no lo vas a recorrer sola."],
            ['Una semana sin rendirte', 'racha_7', 'durazno',
                "¡Siete días seguidos!\n\n¿Te das cuenta de lo constante que eres? Eso es lo que hace la diferencia.\n\nGracias por cuidar tu sueño con tanto esfuerzo. Te mereces todo lo bonito."],
            ['Para el gran día', 'dia_examen', 'rosa',
                "Hoy es el día.\n\nRespira. Todo lo que estudiaste está contigo. Lee con calma, confía en tu primera intuición y no te quedes trabada en una pregunta.\n\nPase lo que pase, ya ganaste: por todo lo que aprendiste y por la persona que eres. Te espero afuera con un abrazo gigante."],
        ];
    }

    /** [emoji, título, detalle, logro] */
    private function rewards(): array
    {
        return [
            ['🍦', 'Vale por un helado', 'El sabor que tú quieras, invito yo.', 'preguntas_50'],
            ['🎬', 'Vale por una noche de película', 'Tú eliges la película y yo llevo la canchita.', 'racha_3'],
            ['🍝', 'Vale por una cena', 'En el lugar que tú elijas.', 'preguntas_100'],
            ['💆', 'Vale por un masaje', 'Para relajar esos hombros de tanto estudiar.', 'simulacro_70'],
            ['✨', 'Vale por un día especial juntos', 'Un día entero planeado por mí, solo para ti.', 'meta_semanal'],
        ];
    }
}
