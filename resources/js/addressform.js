(function (window, document) {
    'use strict';

    function inicializarContenedor(root) {
        if (!root || root.dataset.afInicializado === '1') {
            return;
        }
        root.dataset.afInicializado = '1';

        var lookupTemplate = root.dataset.lookupUrl || '';
        var inputCp = root.querySelector('[data-af-cp]');
        var btnBuscar = root.querySelector('[data-af-buscar]');
        var estadoMsg = root.querySelector('[data-af-mensaje]');
        var selectAsenta = root.querySelector('[data-af-asentamiento]');
        var inputEstado = root.querySelector('[data-af-estado]');
        var inputMunicipio = root.querySelector('[data-af-municipio]');
        var inputCiudad = root.querySelector('[data-af-ciudad]');
        var inputTipoAsenta = root.querySelector('[data-af-tipo-asenta]');
        var inputZona = root.querySelector('[data-af-zona]');
        var inputCalle = root.querySelector('[data-af-calle]');
        var inputNumExt = root.querySelector('[data-af-num-ext]');
        var inputNumInt = root.querySelector('[data-af-num-int]');
        var previewBox = root.querySelector('[data-af-preview]');

        var asentamientosActuales = [];
        var ultimoCpConsultado = '';
        var abortController = null;

        function mostrarMensaje(texto, tipo) {
            if (!estadoMsg) return;
            estadoMsg.textContent = texto || '';
            estadoMsg.classList.remove('text-danger', 'text-success', 'text-secondary-foreground');
            if (tipo === 'error') {
                estadoMsg.classList.add('text-danger');
            } else if (tipo === 'ok') {
                estadoMsg.classList.add('text-success');
            } else {
                estadoMsg.classList.add('text-secondary-foreground');
            }
        }

        function setValor(el, valor) {
            if (el) {
                el.value = valor || '';
            }
        }

        function obtenerSeleccionado() {
            if (!selectAsenta) return null;
            var id = String(selectAsenta.value || '');
            for (var i = 0; i < asentamientosActuales.length; i++) {
                if (String(asentamientosActuales[i].id) === id) {
                    return asentamientosActuales[i];
                }
            }
            return null;
        }

        function aplicarAsentamiento(asenta) {
            if (!asenta) {
                setValor(inputTipoAsenta, '');
                setValor(inputZona, '');
                actualizarPreview();
                return;
            }
            setValor(inputEstado, asenta.estado);
            setValor(inputMunicipio, asenta.municipio);
            setValor(inputCiudad, asenta.ciudad || '');
            setValor(inputTipoAsenta, asenta.tipo_asentamiento);
            setValor(inputZona, asenta.zona);
            actualizarPreview();
        }

        function limpiarCatalogos() {
            asentamientosActuales = [];
            if (selectAsenta) {
                selectAsenta.innerHTML = '<option value="">Ingresa un código postal válido...</option>';
                selectAsenta.disabled = true;
            }
            setValor(inputEstado, '');
            setValor(inputMunicipio, '');
            setValor(inputCiudad, '');
            setValor(inputTipoAsenta, '');
            setValor(inputZona, '');
            actualizarPreview();
        }

        function actualizarPreview() {
            if (!previewBox) return;

            var calle = inputCalle ? inputCalle.value.trim() : '';
            var numExt = inputNumExt ? inputNumExt.value.trim() : '';
            var numInt = inputNumInt ? inputNumInt.value.trim() : '';
            var cp = inputCp ? inputCp.value.trim() : '';
            var estado = inputEstado ? inputEstado.value.trim() : '';
            var municipio = inputMunicipio ? inputMunicipio.value.trim() : '';
            var ciudad = inputCiudad ? inputCiudad.value.trim() : '';
            var tipoAsenta = inputTipoAsenta ? inputTipoAsenta.value.trim() : '';
            var asenta = obtenerSeleccionado();
            var nombreAsenta = asenta ? asenta.asentamiento : '';
            if (!nombreAsenta && selectAsenta && selectAsenta.selectedIndex >= 0) {
                var opt = selectAsenta.options[selectAsenta.selectedIndex];
                if (opt && opt.value) {
                    nombreAsenta = opt.dataset.nombre || opt.textContent.trim();
                }
            }

            var partes = [];
            var lineaCalle = [calle, numExt].filter(Boolean).join(' ');
            if (numInt) {
                lineaCalle = lineaCalle ? lineaCalle + ', Int. ' + numInt : 'Int. ' + numInt;
            }
            if (lineaCalle) partes.push(lineaCalle);

            if (nombreAsenta) {
                partes.push(tipoAsenta ? tipoAsenta + ' ' + nombreAsenta : nombreAsenta);
            }
            if (cp.length === 5) {
                partes.push('C.P. ' + cp);
            }
            if (ciudad && ciudad !== municipio && ciudad !== estado) partes.push(ciudad);
            if (municipio) partes.push(municipio);
            if (estado) partes.push(estado);

            previewBox.textContent = partes.length > 0
                ? partes.join(', ')
                : 'Completa el código postal y los datos de calle para previsualizar la dirección.';
        }

        function buscarCodigoPostal(cp, seleccionarId) {
            var limpio = String(cp || '').replace(/\D+/g, '').slice(0, 5);
            if (limpio.length !== 5) {
                mostrarMensaje('Ingresa los 5 dígitos del código postal.', 'info');
                return;
            }

            if (!lookupTemplate) {
                mostrarMensaje('URL de consulta de código postal no configurada.', 'error');
                return;
            }

            if (abortController) {
                abortController.abort();
            }
            abortController = typeof AbortController !== 'undefined' ? new AbortController() : null;

            ultimoCpConsultado = limpio;
            mostrarMensaje('Buscando código postal ' + limpio + '...', 'info');
            if (btnBuscar) btnBuscar.disabled = true;

            var url = lookupTemplate.replace('__CP__', encodeURIComponent(limpio));

            fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: abortController ? abortController.signal : undefined
            })
                .then(function (resp) {
                    return resp.json().then(function (data) {
                        return { ok: resp.ok, data: data };
                    });
                })
                .then(function (res) {
                    if (btnBuscar) btnBuscar.disabled = false;

                    if (!res.ok || !res.data || !res.data.encontrado) {
                        limpiarCatalogos();
                        mostrarMensaje(
                            (res.data && res.data.mensaje) || 'No se encontraron resultados para el C.P. ' + limpio + '.',
                            'error'
                        );
                        return;
                    }

                    asentamientosActuales = res.data.asentamientos || [];

                    if (selectAsenta) {
                        selectAsenta.innerHTML = '';
                        if (asentamientosActuales.length > 1) {
                            var placeholder = document.createElement('option');
                            placeholder.value = '';
                            placeholder.textContent = 'Selecciona una colonia / asentamiento (' + asentamientosActuales.length + ')...';
                            selectAsenta.appendChild(placeholder);
                        }

                        asentamientosActuales.forEach(function (item) {
                            var opt = document.createElement('option');
                            opt.value = String(item.id);
                            opt.dataset.nombre = item.asentamiento;
                            opt.textContent = item.tipo_asentamiento
                                ? item.asentamiento + ' (' + item.tipo_asentamiento + ')'
                                : item.asentamiento;
                            selectAsenta.appendChild(opt);
                        });

                        selectAsenta.disabled = false;

                        if (seleccionarId) {
                            selectAsenta.value = String(seleccionarId);
                        } else if (asentamientosActuales.length === 1) {
                            selectAsenta.value = String(asentamientosActuales[0].id);
                        }
                    }

                    setValor(inputEstado, res.data.estado);
                    setValor(inputMunicipio, res.data.municipio);
                    setValor(inputCiudad, res.data.ciudad || '');

                    var actual = obtenerSeleccionado() || asentamientosActuales[0] || null;
                    if (actual) {
                        aplicarAsentamiento(actual);
                    }

                    var total = asentamientosActuales.length;
                    mostrarMensaje(
                        'Se ' + (total === 1 ? 'encontró 1 asentamiento' : 'encontraron ' + total + ' asentamientos') + ' para el C.P. ' + res.data.codigo_postal + '.',
                        'ok'
                    );

                    root.dispatchEvent(new CustomEvent('addressform:loaded', {
                        bubbles: true,
                        detail: res.data
                    }));
                })
                .catch(function (err) {
                    if (btnBuscar) btnBuscar.disabled = false;
                    if (err && err.name === 'AbortError') return;
                    mostrarMensaje('Error al consultar el código postal. Intenta nuevamente.', 'error');
                });
        }

        if (inputCp) {
            inputCp.addEventListener('input', function () {
                var limpio = inputCp.value.replace(/\D+/g, '').slice(0, 5);
                if (inputCp.value !== limpio) {
                    inputCp.value = limpio;
                }
                if (limpio.length === 5 && limpio !== ultimoCpConsultado) {
                    buscarCodigoPostal(limpio);
                } else if (limpio.length < 5) {
                    ultimoCpConsultado = '';
                    mostrarMensaje('', 'info');
                    actualizarPreview();
                }
            });

            inputCp.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    buscarCodigoPostal(inputCp.value);
                }
            });
        }

        if (btnBuscar) {
            btnBuscar.addEventListener('click', function () {
                buscarCodigoPostal(inputCp ? inputCp.value : '');
            });
        }

        if (selectAsenta) {
            selectAsenta.addEventListener('change', function () {
                aplicarAsentamiento(obtenerSeleccionado());
            });
        }

        [inputCalle, inputNumExt, inputNumInt].forEach(function (el) {
            if (el) {
                el.addEventListener('input', actualizarPreview);
            }
        });

        // Si el formulario inicia con un CP precargado (edición o validación fallida), cargar opciones
        var cpInicial = inputCp ? inputCp.value.replace(/\D+/g, '') : '';
        var asentaInicial = selectAsenta ? (selectAsenta.dataset.initialValue || '') : '';
        if (cpInicial.length === 5) {
            buscarCodigoPostal(cpInicial, asentaInicial);
        } else {
            actualizarPreview();
        }
    }

    function initAll(scope) {
        var contenedores = (scope || document).querySelectorAll('[data-addressform]');
        contenedores.forEach(inicializarContenedor);
    }

    window.AddressForm = {
        init: initAll,
        initElement: inicializarContenedor
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAll(document);
        });
    } else {
        initAll(document);
    }
})(window, document);
