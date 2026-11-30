<?php

namespace Tests\Feature;

use Tests\TestCase;

class OperationalInterfaceContentTest extends TestCase
{
    public function test_redundant_privacy_copy_is_removed_from_the_operational_interface(): void
    {
        $files = [
            'resources/js/Layouts/AuthenticatedLayout.tsx',
            'resources/js/Pages/Dashboard.tsx',
            'resources/js/Pages/Contingencies/Map.tsx',
            'resources/js/Pages/Contingencies/Show.tsx',
            'resources/js/Pages/Contingencies/Search.tsx',
            'resources/js/Pages/Imports/Index.tsx',
            'resources/js/Pages/Reports/Index.tsx',
        ];

        $content = implode("\n", array_map(
            fn (string $file): string => (string) file_get_contents(base_path($file)),
            $files,
        ));

        $removedMessages = [
            'Resguardo ético',
            'Datos sintéticos y anonimizados para fines académicos.',
            'conteo agregado y anonimizado',
            'Las capas críticas y electrodependientes muestran zonas agregadas',
            'Expediente sintético',
            'Expediente operacional sintético',
            'Conteo agregado de instalaciones prioritarias',
            'Información anonimizada y agregada',
            'Resumen agregado de los puntos de suministro relacionados',
            'La selección usa los filtros aplicados y no cambia los datos del sistema.',
            'Código de cliente sintético',
            'Código de suministro sintético',
            'Archivo sintético',
            'Generador sintético',
            'no provienen de registros reales',
        ];

        foreach ($removedMessages as $message) {
            $this->assertStringNotContainsString($message, $content);
        }
    }

    public function test_traceability_is_kept_in_the_expedient_and_reports_instead_of_the_dashboard(): void
    {
        $dashboard = (string) file_get_contents(base_path('resources/js/Pages/Dashboard.tsx'));
        $expedient = (string) file_get_contents(base_path('resources/js/Pages/Contingencies/Show.tsx'));
        $reports = (string) file_get_contents(base_path('resources/js/Pages/Reports/Index.tsx'));
        $pdf = (string) file_get_contents(base_path('resources/views/reports/contingencies-pdf.blade.php'));

        $this->assertStringNotContainsString('trazabilidad', mb_strtolower($dashboard));
        $this->assertStringContainsString('Trazabilidad de origen', $expedient);
        $this->assertStringContainsString('trazabilidad histórica', $expedient);
        $this->assertStringContainsString('trazabilidad', mb_strtolower($reports));
        $this->assertStringContainsString('Datos de demostración para fines académicos.', $pdf);
        $this->assertSame(1, substr_count($pdf, 'Datos de demostración para fines académicos.'));
        $this->assertStringNotContainsString('Los valores presentados son sintéticos y agregados.', $pdf);
    }

    public function test_reports_do_not_repeat_explanatory_subtitles(): void
    {
        $pdf = (string) file_get_contents(base_path('resources/views/reports/contingencies-pdf.blade.php'));

        foreach ([
            'Propósito del informe.',
            'Distribución esquemática asociada a las fichas incluidas.',
            'Priorización territorial según afectaciones acumuladas dentro de la selección.',
            'Identificación, impacto y evolución de las contingencias seleccionadas.',
        ] as $message) {
            $this->assertStringNotContainsString($message, $pdf);
        }

        $this->assertStringContainsString('“Afectados” agrupa clientes asociados', $pdf);
    }

    public function test_import_results_explain_partial_rejections_without_redundant_demo_copy(): void
    {
        $imports = (string) file_get_contents(base_path('resources/js/Pages/Imports/Index.tsx'));

        $this->assertStringContainsString('las filas válidas se incorporaron y las rechazadas no se agregaron', $imports);
        $this->assertStringContainsString('Ver detalle', $imports);
        $this->assertStringContainsString("UNKNOWN_FEEDER: 'Alimentador no registrado'", $imports);
        $this->assertStringNotContainsString('los rechazos son casos de prueba deliberados', $imports);
        $this->assertStringNotContainsString('no provienen de registros reales', $imports);
    }

    public function test_generated_operational_copy_uses_neutral_language(): void
    {
        $generator = (string) file_get_contents(base_path('database/synthetic/generate_synthetic.php'));
        $importer = (string) file_get_contents(base_path('app/Services/Imports/ImportContingencies.php'));

        foreach ([
            'no representa un evento real',
            'Contingencia sintetica registrada por importacion.',
            'Asignacion sintetica a equipo de operacion.',
            'Analisis sintetico de la contingencia en curso.',
            'Suministro restablecido en escenario sintetico.',
            'Antecedente de terreno sintetico incorporado al expediente.',
        ] as $message) {
            $this->assertStringNotContainsString($message, $generator);
        }

        $this->assertStringNotContainsString('Contingencia sintética incorporada mediante importación controlada.', $importer);
        $this->assertStringContainsString('Interrupción asociada a falla de equipamiento.', $generator);
        $this->assertStringContainsString('Contingencia incorporada mediante importación controlada.', $importer);
    }

    public function test_qa_access_and_download_safeguards_are_present(): void
    {
        $login = (string) file_get_contents(base_path('resources/js/Pages/Auth/Login.tsx'));
        $registration = (string) file_get_contents(base_path('resources/js/Pages/Auth/Register.tsx'));
        $reports = (string) file_get_contents(base_path('resources/js/Pages/Reports/Index.tsx'));

        $this->assertStringContainsString('new FormData(event.currentTarget)', $login);
        $this->assertStringContainsString('type="submit"', $login);
        $this->assertStringContainsString('Ingresando…', $login);

        $this->assertStringContainsString("route('register')", $login);
        $this->assertStringContainsString('Crear cuenta de consulta', $registration);
        $this->assertStringContainsString('La cuenta durará siete días', $registration);

        $this->assertStringContainsString("fetch(exportUrl('reports.csv')", $reports);
        $this->assertStringContainsString('URL.createObjectURL', $reports);
        $this->assertStringNotContainsString("<a href={exportUrl('reports.csv')}", $reports);
    }

    public function test_public_access_uses_a_compact_institutional_identity(): void
    {
        $layout = (string) file_get_contents(base_path('resources/js/Layouts/GuestLayout.tsx'));
        $login = (string) file_get_contents(base_path('resources/js/Pages/Auth/Login.tsx'));

        $this->assertStringContainsString('ApplicationLogo', $layout);
        $this->assertStringContainsString('SIGCEL', $layout);
        $this->assertStringContainsString('Sistema de Información Georeferenciado Centralizado Eléctrico', $layout);
        $this->assertStringContainsString('bg-amber-400', $layout);
        $this->assertStringNotContainsString('SIGCEL Luzparral', $login);
        $this->assertStringNotContainsString('¿Participas en las pruebas de SIGCEL?', $login);
    }

    public function test_profile_interface_is_presented_in_spanish(): void
    {
        $files = [
            'resources/js/Pages/Profile/Edit.tsx',
            'resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.tsx',
            'resources/js/Pages/Profile/Partials/UpdatePasswordForm.tsx',
        ];
        $content = implode("\n", array_map(
            fn (string $file): string => (string) file_get_contents(base_path($file)),
            $files,
        ));

        $this->assertStringContainsString('Información del perfil', $content);
        $this->assertStringContainsString('Actualizar contraseña', $content);
        $this->assertStringContainsString('Contraseña actual', $content);
        $this->assertStringNotContainsString('Profile Information', $content);
        $this->assertStringNotContainsString('Update Password', $content);
        $this->assertStringNotContainsString('Current Password', $content);
    }

    public function test_teacher_feedback_quick_fixes_are_present(): void
    {
        $shell = (string) file_get_contents(base_path('resources/views/app.blade.php'));
        $app = (string) file_get_contents(base_path('resources/js/app.tsx'));
        $authenticatedLayout = (string) file_get_contents(base_path('resources/js/Layouts/AuthenticatedLayout.tsx'));
        $guestLayout = (string) file_get_contents(base_path('resources/js/Layouts/GuestLayout.tsx'));
        $dashboard = (string) file_get_contents(base_path('resources/js/Pages/Dashboard.tsx'));
        $detail = (string) file_get_contents(base_path('resources/js/Pages/Contingencies/Show.tsx'));
        $registration = (string) file_get_contents(base_path('resources/js/Pages/Auth/Register.tsx'));
        $reports = (string) file_get_contents(base_path('resources/js/Pages/Reports/Index.tsx'));
        $reportPdf = (string) file_get_contents(base_path('resources/views/reports/contingencies-pdf.blade.php'));

        $this->assertStringContainsString('rel="icon"', $shell);
        $this->assertStringContainsString("'SIGCEL Luzparral'", $app);
        $this->assertStringContainsString('Sistema de Información Georeferenciado Centralizado Eléctrico', $authenticatedLayout);
        $this->assertStringContainsString('Sistema de Información Georeferenciado Centralizado Eléctrico', $guestLayout);
        $assetHelper = (string) file_get_contents(base_path('resources/js/assetUrl.ts'));
        $this->assertStringContainsString("assetUrl from '@/assetUrl'", $authenticatedLayout);
        $this->assertStringContainsString('meta[name="asset-base-url"]', $assetHelper);
        $this->assertStringNotContainsString('src="/images/', $authenticatedLayout);
        $this->assertStringContainsString('Todos los campos son obligatorios.', $registration);
        $this->assertStringContainsString('apóstrofos', $registration);
        $this->assertStringContainsString('auth.permissions.viewMap &&', $detail);
        $this->assertStringContainsString('La búsqueda utiliza coincidencias parciales', $dashboard);
        $this->assertStringContainsString('Hasta 12 fechas con actividad', $dashboard);
        $this->assertStringContainsString('Clientes', $dashboard);
        $this->assertStringContainsString('Seleccione un encabezado para ordenar', $dashboard);
        $this->assertStringContainsString('aria-label={`Ordenar por ${label}`}', $dashboard);
        $this->assertStringContainsString('Clientes afectados activos', $dashboard);
        $this->assertStringContainsString('por suministro con duración registrada', $dashboard);
        $this->assertStringNotContainsString('Detalle de contingencia', $authenticatedLayout);
        $this->assertStringContainsString('>Detalle de contingencia</h1>', $detail);
        $this->assertStringContainsString('1. Defina la información que necesita', $reports);
        $this->assertStringContainsString('2. Seleccione el documento a generar', $reports);
        $this->assertStringNotContainsString('Aproximadamente', $reports);
        $this->assertStringContainsString('font-size: 9.5px', $reportPdf);
        $this->assertStringContainsString('$rows->chunk(3)', $reportPdf);
        $this->assertStringContainsString('$detailChunks->count()', $reportPdf);
        $this->assertStringContainsString('font-size: 13.5px', $reportPdf);
        $this->assertStringContainsString('hasta tres fichas por página', $reportPdf);
        $this->assertStringContainsString('Detalle de contingencias', $reportPdf);
        $this->assertStringNotContainsString('Reposición estimada</div>', $reportPdf);
    }

    public function test_dashboard_chart_and_map_have_responsive_size_recovery(): void
    {
        $dashboard = (string) file_get_contents(base_path('resources/js/Pages/Dashboard.tsx'));
        $map = (string) file_get_contents(base_path('resources/js/Pages/Contingencies/Map.tsx'));

        $this->assertStringContainsString('h-[220px] w-full min-w-[600px] sm:h-[260px]', $dashboard);
        $this->assertStringContainsString('new ResizeObserver(refreshSize)', $map);
        $this->assertStringContainsString('map.invalidateSize({ animate: false })', $map);
        $this->assertStringContainsString('h-[460px] w-full sm:h-[560px] xl:h-[620px]', $map);
    }

    public function test_expired_csrf_session_has_a_safe_login_recovery(): void
    {
        $bootstrap = (string) file_get_contents(base_path('bootstrap/app.php'));

        $this->assertStringContainsString('TokenMismatchException', $bootstrap);
        $this->assertStringContainsString("return redirect()->route('login')->with(", $bootstrap);
        $this->assertStringContainsString('Tu sesión expiró. Ingresa nuevamente para continuar.', $bootstrap);
    }

    public function test_commune_and_status_distributions_use_separate_complementary_pie_charts(): void
    {
        $dashboard = (string) file_get_contents(base_path('resources/js/Pages/Dashboard.tsx'));
        $tablePosition = strpos($dashboard, 'Contingencias eléctricas');
        $communeChartPosition = strpos($dashboard, 'id="commune-distribution-title"');
        $statusChartPosition = strpos($dashboard, 'id="status-distribution-title"');

        $this->assertIsInt($tablePosition);
        $this->assertIsInt($communeChartPosition);
        $this->assertIsInt($statusChartPosition);
        $this->assertGreaterThan($tablePosition, $communeChartPosition);
        $this->assertGreaterThan($tablePosition, $statusChartPosition);
        $this->assertStringContainsString('DistributionPieChart', $dashboard);
        $this->assertStringContainsString('ariaLabel="Distribución de contingencias por comuna"', $dashboard);
        $this->assertStringContainsString('ariaLabel="Distribución de contingencias por estado"', $dashboard);
        $this->assertStringContainsString('xl:grid-cols-[minmax(0,1.55fr)_minmax(320px,0.85fr)]', $dashboard);
        $this->assertStringContainsString('prominent', $dashboard);
        $this->assertStringNotContainsString('Estados del período', $dashboard);
        $this->assertStringNotContainsString('Clientes afectados acumulados en la selección.', $dashboard);
    }
}
