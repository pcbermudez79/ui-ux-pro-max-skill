/* =========================================================================
 * report_config.js
 * Lógica de comportamiento dinámico para el formulario de configuración
 * de reportes y validaciones del lado cliente.
 * Compatible con jQuery 1.x (Bootstrap 3.x).
 * ========================================================================= */

(function () {
    'use strict';

    /**
     * Aplica la confirmación a botones con [data-confirm].
     */
    function bindConfirmButtons() {
        $(document).on('click', '[data-confirm]', function (e) {
            var msg = $(this).attr('data-confirm') || '¿Confirma la operación?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    }

    /**
     * Muestra/oculta los grupos de selección de días según frecuencia.
     * @param {string} freq Valor de la frecuencia ("1","2","3","4")
     */
    function toggleDayGroups(freq) {
        var $diaria  = $('#grpDiaria');
        var $semanal = $('#grpSemanal');
        var $info    = $('#grpInfoSinDias');

        $diaria.hide();
        $semanal.hide();
        $info.hide();

        if (freq === '1') {
            $diaria.show();
            $('#dia_semanal').val('');
        } else if (freq === '2') {
            $semanal.show();
            $('input[name="dias_diaria[]"]').prop('checked', false);
        } else if (freq === '3' || freq === '4') {
            $info.show();
            $('input[name="dias_diaria[]"]').prop('checked', false);
            $('#dia_semanal').val('');
        }
    }

    /**
     * Valida la hora seleccionada en el rango 06:00 - 12:00.
     * @param {string} hora "HH:MM"
     * @returns {boolean}
     */
    function validateHora(hora) {
        if (!/^\d{2}:\d{2}$/.test(hora)) {
            return false;
        }
        var parts = hora.split(':');
        var hh = parseInt(parts[0], 10);
        var mm = parseInt(parts[1], 10);
        if (isNaN(hh) || isNaN(mm)) {
            return false;
        }
        if (hh < 6) {
            return false;
        }
        if (hh > 12) {
            return false;
        }
        if (hh === 12 && mm > 0) {
            return false;
        }
        return true;
    }

    /**
     * Validación al envío del formulario.
     */
    function bindFormValidation() {
        var $form = $('#formConfig');
        if ($form.length === 0) {
            return;
        }

        $form.on('submit', function (e) {
            var errors = [];

            var codigo = $.trim($('#codigo_rpt').val() || '');
            if (codigo === '') {
                errors.push('Debe seleccionar un reporte.');
            }

            var freq = $.trim($('#fregen_rpt').val() || '');
            if (['1', '2', '3', '4'].indexOf(freq) === -1) {
                errors.push('Debe seleccionar una frecuencia.');
            }

            var hora = $.trim($('#horgen_rpt').val() || '');
            if (hora === '') {
                errors.push('Debe ingresar la hora de generación.');
            } else if (!validateHora(hora)) {
                errors.push('La hora debe estar entre 06:00 y 12:00.');
            }

            if (freq === '1') {
                var marcados = $('input[name="dias_diaria[]"]:checked').length;
                if (marcados === 0) {
                    errors.push('Para frecuencia diaria debe seleccionar al menos un día.');
                }
                // por seguridad: si Domingo se marca de algún modo, se rechaza
                if ($('input[name="dias_diaria[]"][value="D"]:checked').length > 0) {
                    errors.push('No se permite configurar el domingo.');
                }
            } else if (freq === '2') {
                var dia = $.trim($('#dia_semanal').val() || '');
                if (dia === '') {
                    errors.push('Para frecuencia semanal debe seleccionar un día.');
                }
                if (dia === 'D') {
                    errors.push('No se permite configurar el domingo.');
                }
            }

            if (errors.length > 0) {
                e.preventDefault();
                alert(errors.join('\n'));
                return false;
            }
            return true;
        });
    }

    /**
     * Inicialización al cargar el DOM.
     */
    $(function () {
        bindConfirmButtons();

        var $freq = $('#fregen_rpt');
        if ($freq.length) {
            toggleDayGroups($freq.val());
            $freq.on('change', function () {
                toggleDayGroups($(this).val());
            });
        }

        bindFormValidation();
    });
})();
