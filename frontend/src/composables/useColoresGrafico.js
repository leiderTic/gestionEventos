import { computed, ref, onMounted, onUnmounted } from 'vue';
import ChartDataLabels from 'chartjs-plugin-datalabels';

// Valores escritos sobre el gráfico (como en Tableau). Se pasa a cada <Chart :plugins>, no de forma global
export const PLUGINS_GRAFICO = [ChartDataLabels];

/**
 * Colores de los gráficos desde los tokens del tema (sin hexadecimales). Se recalculan cuando cambian las clases o
 * los estilos de <html> (modo oscuro, color primario), es decir, después de que el tema ya aplicó sus variables.
 * `escala(n)` da n tonos del primario, del más claro al más oscuro, para series ordenadas (etapas).
 */
// Paletas del tema (Aura) para series sin orden, como los técnicos
const CATEGORICOS = ['sky', 'amber', 'violet', 'rose', 'teal', 'orange', 'indigo', 'lime', 'fuchsia', 'cyan'];

export function useColoresGrafico() {
    const version = ref(0);
    const observador = new MutationObserver(() => version.value++);
    onMounted(() => observador.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'style'] }));
    onUnmounted(() => observador.disconnect());

    return computed(() => {
        void version.value;
        const css = getComputedStyle(document.documentElement);
        const token = (nombre) => css.getPropertyValue(nombre).trim();
        const tonos = [200, 300, 400, 500, 600, 700, 800, 900].map((t) => token(`--p-primary-${t}`));

        return {
            texto: token('--text-color'),
            textoSecundario: token('--text-color-secondary'),
            borde: token('--surface-border'),
            primario: token('--p-primary-500'),
            primarioSuave: token('--p-primary-200'),
            neutro: token('--p-surface-300'),
            // Texto sobre un relleno: claro sobre el primario, oscuro sobre los tonos suaves (en ambos modos)
            sobrePrimario: token('--p-primary-contrast-color'),
            sobreSuave: token('--p-surface-900'),
            // Un color fijo por técnico (posición en la lista de técnicos del reporte), igual en todas las hojas
            categoricos: (n) => Array.from({ length: n }, (_, i) => token(`--p-${CATEGORICOS[i % CATEGORICOS.length]}-500`)),
            escala: (n) => Array.from({ length: n }, (_, i) => tonos[Math.round((i * (tonos.length - 1)) / Math.max(n - 1, 1))])
        };
    });
}

/** Opciones comunes de chart.js: ejes y leyenda con los colores del tema. */
export function opcionesBase(colores, { horizontal = false, apilado = false, leyenda = true, formatoValor = (v) => v, etiquetas = false, maximo = null } = {}) {
    const ejeValor = {
        stacked: apilado,
        beginAtZero: true,
        ticks: { color: colores.textoSecundario, precision: 0, callback: (v) => formatoValor(v) },
        grid: { color: colores.borde, drawBorder: false },
        // Espacio para el valor escrito al final de la barra (con tope fijo, p. ej. 100 %, el espacio va en el margen)
        grace: etiquetas && !apilado && maximo === null ? '12%' : 0,
        ...(maximo !== null && { max: maximo })
    };
    const ejeCategoria = { stacked: apilado, ticks: { color: colores.texto, font: { weight: 600 } }, grid: { display: false, drawBorder: false } };

    return {
        indexAxis: horizontal ? 'y' : 'x',
        maintainAspectRatio: false,
        layout: { padding: etiquetas && maximo !== null ? (horizontal ? { right: 44 } : { top: 20 }) : 0 },
        plugins: {
            legend: { display: leyenda, position: 'bottom', labels: { color: colores.texto, usePointStyle: true, boxWidth: 8 } },
            datalabels: etiquetas ? etiquetasValor(colores, { apilado, horizontal, formatoValor }) : { display: false },
            tooltip: { callbacks: { label: (ctx) => ` ${ctx.dataset.label ? ctx.dataset.label + ': ' : ''}${formatoValor(horizontal ? ctx.parsed.x : ctx.parsed.y)}` } }
        },
        scales: horizontal ? { x: ejeValor, y: ejeCategoria } : { x: ejeCategoria, y: ejeValor },
        onHover: (evento, elementos) => {
            evento.native.target.style.cursor = elementos.length ? 'pointer' : 'default';
        }
    };
}

/** Número con coma decimal (es-BO), hasta un decimal: porcentajes y promedios del reporte. */
export const formatDecimal = (valor) => Number(valor || 0).toLocaleString('es-BO', { maximumFractionDigits: 1 });

/** Parte un nombre largo en renglones (chart.js acepta un arreglo como etiqueta) para no inclinar el eje. */
export function partirEtiqueta(texto, largo = 12) {
    return texto.split(' ').reduce((renglones, palabra) => {
        const ultimo = renglones[renglones.length - 1];
        if (ultimo && (ultimo + ' ' + palabra).length <= largo) renglones[renglones.length - 1] = `${ultimo} ${palabra}`;
        else renglones.push(palabra);
        return renglones;
    }, []);
}

/** Valor de cada barra: al final si son barras simples; dentro del tramo si están apiladas (sin ceros ni tramos mínimos). */
function etiquetasValor(colores, { apilado, horizontal, formatoValor }) {
    return {
        display: (ctx) => {
            const valor = ctx.dataset.data[ctx.dataIndex];
            // Sin dato no hay valor; un 0 real se escribe en barras simples (p. ej. 0 días)
            if (valor === null || valor === undefined || (apilado && !valor)) return false;
            if (!apilado) return true;
            // En un tramo apilado, solo si el texto cabe dentro
            const tramo = ctx.chart.getDatasetMeta(ctx.datasetIndex).data[ctx.dataIndex];
            const largo = horizontal ? Math.abs(tramo.x - tramo.base) : Math.abs(tramo.y - tramo.base);
            const texto = String(formatoValor(valor)).length * 6.5 + 8;
            return largo >= (horizontal ? texto : 16);
        },
        anchor: apilado ? 'center' : 'end',
        align: apilado ? 'center' : horizontal ? 'end' : 'top',
        offset: 2,
        clamp: true,
        color: (ctx) => (apilado ? (ctx.dataset.textoSobre ?? colores.sobreSuave) : colores.texto),
        font: { weight: 'bold', size: 11 },
        formatter: (valor) => formatoValor(valor)
    };
}
