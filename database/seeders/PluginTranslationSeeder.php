<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Store\Plugin;
use App\Models\Store\PluginTranslation;
use Illuminate\Database\Seeder;

/** The store's cards in English and Spanish; every plugin with a shelf has both. */
final class PluginTranslationSeeder extends Seeder
{
    private const array CARDS = [
        'photo-estimate-ai' => [
            'en' => ['Photo Estimate AI', 'Price a job from a photo.', 'Take a photo of the job and get a low and high price from the same engine that prices your quotes. Covers about 24 photo estimates a month. Pro and Workforce already include them without a limit.'],
            'es' => ['Estimado por foto con IA', 'Cotiza un trabajo con una foto.', 'Toma una foto del trabajo y recibe un precio mínimo y máximo del mismo motor que cotiza tus presupuestos. Alcanza para unos 24 estimados por foto al mes. Pro y Workforce ya los incluyen sin límite.'],
        ],
        'material-list-ai' => [
            'en' => ['Material List AI', 'The materials a job needs, listed.', 'Describe the job and get the list of materials with quantities, ready to copy into a quote. Each list uses 25 credits; the plan includes 400 a month.'],
            'es' => ['Lista de materiales con IA', 'Los materiales de un trabajo, en una lista.', 'Describe el trabajo y recibe la lista de materiales con cantidades, lista para copiar en un presupuesto. Cada lista usa 25 créditos; el plan incluye 400 al mes.'],
        ],
        'receipt-scanner' => [
            'en' => ['Receipt Scanner', 'Snap a receipt, keep the numbers.', 'Take a photo of a receipt and the vendor, the date and the total are read for you and saved with the job. Buy it once; the AI that reads the receipts is a small monthly charge. Pro and Workforce include it.'],
            'es' => ['Escáner de recibos', 'Toma la foto del recibo y guarda los números.', 'Toma la foto de un recibo y se leen el proveedor, la fecha y el total, y se guardan con el trabajo. Se compra una vez; la IA que lee los recibos es un cargo mensual pequeño. Pro y Workforce lo incluyen.'],
        ],
        'mileage-log' => [
            'en' => ['Mileage Log', 'Every work mile, ready for taxes.', 'Log the miles you drive for work, trip by trip, and keep a record you can hand to whoever does your taxes. Buy it once, or get it with Pro and Workforce.'],
            'es' => ['Registro de millas', 'Cada milla de trabajo, lista para los impuestos.', 'Anota las millas que manejas por trabajo, viaje por viaje, y guarda un registro para quien te lleva los impuestos. Cómpralo una vez, o viene con Pro y Workforce.'],
        ],
        'earnings-tracker' => [
            'en' => ['Earnings Tracker', 'What you were paid, and what is still owed.', 'See what you were paid this week and this month, what customers still owe you, your average invoice and the commissions from referred jobs. Buy it once, or get it with Workforce.'],
            'es' => ['Control de ingresos', 'Lo que te pagaron y lo que te deben.', 'Ve lo que te pagaron esta semana y este mes, lo que tus clientes todavía te deben, tu factura promedio y las comisiones por trabajos referidos. Cómpralo una vez, o viene con Workforce.'],
        ],
        'materials-and-prices' => [
            'en' => ['Materials and Prices', 'The materials a job needs, with store prices.', 'Every photo estimate lists the materials the job needs with quantities and prices from Home Depot and Lowe\'s, ready to put on a quote. Part of the Pro and Workforce plans.'],
            'es' => ['Materiales y precios', 'Los materiales de un trabajo, con precios de tienda.', 'Cada estimado por foto lista los materiales que necesita el trabajo, con cantidades y precios de Home Depot y Lowe\'s, listos para tu presupuesto. Parte de los planes Pro y Workforce.'],
        ],
        'review-requests' => [
            'en' => ['Review Requests', 'Ask happy customers for a review.', 'Send a customer a review request in one tap, and Hometown asks again after each finished job. The reviews show on your public profile. Free.'],
            'es' => ['Pedir reseñas', 'Pide una reseña a los clientes contentos.', 'Manda una solicitud de reseña en un toque, y Hometown vuelve a pedirla después de cada trabajo terminado. Las reseñas salen en tu perfil público. Gratis.'],
        ],
        'before-and-after' => [
            'en' => ['Before and After', 'Show the work that wins the next job.', 'Post a finished job with its before and after photos and what you charged. It shows on your profile and in the feed homeowners browse. Free.'],
            'es' => ['Antes y después', 'Muestra el trabajo que te consigue el siguiente.', 'Publica un trabajo terminado con sus fotos de antes y después y lo que cobraste. Sale en tu perfil y en el feed que ven los propietarios. Gratis.'],
        ],
        'customers' => [
            'en' => ['Customers', 'Every customer, with their jobs and texts.', 'Keep each customer with their address, phone, jobs, quotes, invoices and texts in one place, and reach them in a tap. Free.'],
            'es' => ['Clientes', 'Cada cliente, con sus trabajos y mensajes.', 'Guarda a cada cliente con su dirección, teléfono, trabajos, presupuestos, facturas y mensajes en un solo lugar, y contáctalo en un toque. Gratis.'],
        ],
        'quotes' => [
            'en' => ['Quotes', 'Send a price the customer can approve.', 'Write a quote with its lines, send it by text or email, and the customer approves it from their phone. An approved quote becomes the job. Free.'],
            'es' => ['Presupuestos', 'Manda un precio que el cliente puede aprobar.', 'Arma un presupuesto con sus conceptos, mándalo por mensaje o correo y el cliente lo aprueba desde su teléfono. Un presupuesto aprobado se vuelve el trabajo. Gratis.'],
        ],
        'invoices' => [
            'en' => ['Invoices', 'Bill a job and get paid.', 'Turn a finished job into an invoice, send it, and see what is paid and what is still owed. Free.'],
            'es' => ['Facturas', 'Cobra un trabajo y recibe el pago.', 'Convierte un trabajo terminado en factura, mándala y ve qué está pagado y qué se debe todavía. Gratis.'],
        ],
        'schedule' => [
            'en' => ['Schedule', 'Your jobs by day and week.', 'See your jobs on a day or week calendar, move them with a drag, and block off the time you are not working. Free.'],
            'es' => ['Agenda', 'Tus trabajos por día y por semana.', 'Ve tus trabajos en un calendario de día o de semana, muévelos arrastrando y bloquea el tiempo en que no trabajas. Gratis.'],
        ],
        'how-to-guides' => [
            'en' => ['How To Guides', 'Step by step for the job in front of you.', 'Describe the job and get the steps, the tools and the materials it takes, written for a pro. Buy it once; the AI that writes the guides is a small monthly charge. Pro and Workforce include it.'],
            'es' => ['Guías paso a paso', 'Los pasos del trabajo que tienes enfrente.', 'Describe el trabajo y recibe los pasos, las herramientas y los materiales que lleva, escritos para un profesional. Se compra una vez; la IA que escribe las guías es un cargo mensual pequeño. Pro y Workforce lo incluyen.'],
        ],
        'prospects' => [
            'en' => ['Prospects', 'Find homes and businesses that need your trade.', 'Search an area for the properties and businesses most likely to hire your trade, and keep them as leads. Buy it once; the map searches are a small monthly charge. Pro and Workforce include it.'],
            'es' => ['Prospectos', 'Encuentra casas y negocios que necesitan tu oficio.', 'Busca en una zona las propiedades y negocios con más probabilidad de contratar tu oficio, y guárdalos como prospectos. Se compra una vez; las búsquedas en el mapa son un cargo mensual pequeño. Pro y Workforce lo incluyen.'],
        ],
        'estimate-templates' => [
            'en' => ['Estimate templates', 'Start each quote from your own template.', 'Save the lines you quote again and again as templates and start a new quote from one.'],
            'es' => ['Plantillas de presupuesto', 'Empieza cada presupuesto con tu plantilla.', 'Guarda como plantilla las líneas que cotizas una y otra vez, y empieza un presupuesto nuevo desde una.'],
        ],
        'google-reviews-sync' => [
            'en' => ['Google reviews', 'Your Google reviews on your page.', 'Connect your Google Business Profile and show your rating and latest reviews on your Hometown page.'],
            'es' => ['Reseñas de Google', 'Tus reseñas de Google en tu página.', 'Conecta tu perfil de empresa de Google y muestra tu calificación y tus últimas reseñas en tu página de Hometown.'],
        ],
        'biab-lawn-care' => [
            'en' => ['Lawn care business setup', 'Set up a lawn care business in one step.', 'Fills in your trades, hourly rate, weekly hours and the punch lists and messages a lawn care business uses. It only fills what is empty.'],
            'es' => ['Arranque para jardinería', 'Arma un negocio de jardinería en un paso.', 'Llena tus oficios, tarifa por hora, horario semanal y las listas y mensajes que usa un negocio de jardinería. Solo llena lo que está vacío.'],
        ],
        'biab-cleaning' => [
            'en' => ['Cleaning business setup', 'Set up a cleaning business in one step.', 'Fills in your trades, hourly rate, weekly hours and the punch lists and messages a cleaning business uses. It only fills what is empty.'],
            'es' => ['Arranque para limpieza', 'Arma un negocio de limpieza en un paso.', 'Llena tus oficios, tarifa por hora, horario semanal y las listas y mensajes que usa un negocio de limpieza. Solo llena lo que está vacío.'],
        ],
        'biab-pool-service' => [
            'en' => ['Pool service business setup', 'Set up a pool service business in one step.', 'Fills in your trades, hourly rate, weekly hours and the punch lists and messages a pool service uses. It only fills what is empty.'],
            'es' => ['Arranque para albercas', 'Arma un negocio de albercas en un paso.', 'Llena tus oficios, tarifa por hora, horario semanal y las listas y mensajes que usa un servicio de albercas. Solo llena lo que está vacío.'],
        ],
        'biab-mobile-mechanic' => [
            'en' => ['Mobile mechanic business setup', 'Set up a mobile mechanic business in one step.', 'Fills in your trades, hourly rate, weekly hours and the punch lists and messages a mobile mechanic uses. It only fills what is empty.'],
            'es' => ['Arranque para mecánico a domicilio', 'Arma un negocio de mecánica a domicilio en un paso.', 'Llena tus oficios, tarifa por hora, horario semanal y las listas y mensajes que usa un mecánico a domicilio. Solo llena lo que está vacío.'],
        ],
    ];

    public function run(): void
    {
        foreach (self::CARDS as $slug => $locales) {
            $plugin = Plugin::query()->where('slug', $slug)->first();
            if (! $plugin instanceof Plugin) {
                continue;
            }

            foreach ($locales as $locale => [$name, $tagline, $description]) {
                PluginTranslation::query()->updateOrCreate(['plugin_id' => $plugin->id, 'locale' => $locale], ['name' => $name, 'tagline' => $tagline, 'description_md' => $description]);
            }
        }
    }
}
