<?php

namespace App\Filters;

use App\Libraries\FiltroSucursal;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Impide abrir por id datos de una sucursal que el usuario no tiene.
 *
 * Los listados se filtran en cada consulta (FiltroSucursal), pero muchas pantallas
 * reciben el id de un cliente, factura o cotización:
 * con solo cambiar el número se veían datos de otra sucursal. Este filtro
 * corre antes de cualquier controlador y revisa esos parámetros (GET y POST).
 *
 *  - idcliente / id_cliente en cualquier ruta: siempre es un cliente (usuarios2).
 *  - "id" (u otro nombre) en las rutas de $porRuta: su significado depende de la ruta.
 *
 * Si el registro no existe se deja pasar (no hay nada que mostrar y algunas altas
 * envían el id nuevo). Una ruta nueva que reciba un id de otro tipo debe agregarse aquí.
 */
class SucursalFilter implements FilterInterface
{
    /** Parámetros que en cualquier ruta son el id de un cliente. */
    private const PARAMETROS_CLIENTE = ['idcliente', 'id_cliente'];

    /**
     * "controlador/metodo" (minúsculas) => [parámetro => tipo].
     * Tipos: cliente, factura, cotizacion, documento, nota, contacto. Un módulo nuevo agrega aquí su tipo y sus rutas.
     * (F2-1: documento, nota y contacto; antes las acciones sobre documentos y notas recibían el id del registro
     * sin revisar la sucursal de su cliente.)
     *
     * (Retirados: servicio en F2-0a2, al quedar sin rutas tras borrar Herramientas en F2-0a1;
     * instalacion en F2-0a5, sin rutas desde F2-0a4 y junto con la tabla instalaciones.)
     */
    private const POR_RUTA = [
        // Ficha y pestañas del cliente: "id" es el cliente
        'clientes/detalleuser' => ['id' => 'cliente'],
        'clientes/documentos_cliente' => ['id' => 'cliente'],
        'clientes/contactos_cliente' => ['id' => 'cliente'],
        'clientes/get_contactos_json' => ['id' => 'cliente'],
        'clientes/get_log_json' => ['id' => 'cliente'],
        'clientes/log_cliente' => ['id' => 'cliente'],
        'clientes/nav_email_sms' => ['id' => 'cliente'],
        'clientes/new_message' => ['id' => 'cliente'],
        'clientes/nuevo_mensaje_cliente' => ['id' => 'cliente'],
        'clientes/modal_new_nota' => ['id' => 'cliente'],
        // Documentos, notas y contactos del cliente: "id" es el registro (F2-1)
        'clientes/render_documento_nota' => ['id' => 'documento'],
        'clientes/modal_edit_documento' => ['id' => 'documento'],
        'clientes/save_edit_documento_cliente' => ['id' => 'documento'],
        'clientes/remove_documento' => ['id' => 'documento'],
        'clientes/delete_documento' => ['id' => 'documento'],
        'clientes/render_img_nota' => ['id' => 'nota'],
        'clientes/delete_nota' => ['id' => 'nota'],
        'clientes/guardar_contacto' => ['id_contacto' => 'contacto'],
        'clientes/delete_contacto' => ['id_contacto' => 'contacto'],
        'clientes/principal_contacto' => ['id_contacto' => 'contacto'],
        'finanzas/addpago' => ['id' => 'cliente'],
        // Facturas
        'finanzas/factura_pdf' => ['fc' => 'factura'],
        'finanzas/transacciones' => ['id' => 'factura'],
        'finanzas/viewuser' => ['id' => 'factura'],
        // Cotizaciones
        'cotizaciones/acepcot' => ['id' => 'cotizacion'],
        'cotizaciones/deletecot' => ['id' => 'cotizacion'],
        'cotizaciones/resendmail' => ['id' => 'cotizacion'],
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_cli() || !$request instanceof IncomingRequest || empty(session('id_usuario8291')) || FiltroSucursal::todas()) {
            return;
        }

        $reglas = array_fill_keys(self::PARAMETROS_CLIENTE, 'cliente') + (self::POR_RUTA[$this->ruta($request)] ?? []);
        foreach ($reglas as $parametro => $tipo) {
            $valor = $request->getGet($parametro) ?? $request->getPost($parametro);
            if (!is_scalar($valor) || !ctype_digit(trim((string) $valor))) {
                continue; // vacío, "TODOS", arreglos...: lo resuelve el filtro del listado
            }
            $sucursal = $this->sucursalDe($tipo, (int) $valor);
            if ($sucursal !== null && !$this->permitida($sucursal)) {
                log_message('warning', sprintf('Acceso bloqueado por sucursal: usuario %s, %s %s=%s (%s)',
                    session('id_usuario8291'), $this->ruta($request), $parametro, $valor, $tipo));

                return $this->denegar($request);
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * Sucursal del registro, o null si no existe.
     */
    private function sucursalDe(string $tipo, int $id): ?int
    {
        $db = db_connect();
        $fila = match ($tipo) {
            'cliente'     => $db->table('usuarios2')->select('sucursal')->where('id', $id)->get()->getRow(),
            'factura'     => $db->table('facturas f')->select('u.sucursal')->join('usuarios2 u', 'u.id = f.idcliente')->where('f.id', $id)->get()->getRow(),
            'cotizacion'  => $db->table('cotizaciones')->select('sucursal')->where('id', $id)->get()->getRow(),
            'documento'   => $db->table('documentos d')->select('u.sucursal')->join('usuarios2 u', 'u.id = d.idcliente')->where('d.id', $id)->get()->getRow(),
            'nota'        => $db->table('notas n')->select('u.sucursal')->join('usuarios2 u', 'u.id = n.idcliente')->where('n.id', $id)->get()->getRow(),
            'contacto'    => $db->table('cliente_contactos c')->select('u.sucursal')->join('usuarios2 u', 'u.id = c.id_cliente')->where('c.id', $id)->get()->getRow(),
            default       => null,
        };

        return $fila ? (int) $fila->sucursal : null;
    }

    private function permitida(int $sucursal): bool
    {
        return FiltroSucursal::permite($sucursal);
    }

    private function denegar(IncomingRequest $request): ResponseInterface
    {
        $respuesta = Services::response();
        if (str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json')) {
            return $respuesta->setJSON(['data' => [], 'error' => 'Registro de otra sucursal']);
        }
        if (strtoupper($request->getMethod()) !== 'GET') {
            return $respuesta->setBody('<p>ACCESO DENEGADO.</p>');
        }

        return $respuesta->setBody(view('errors/acceso_denegado', [
            'permiso' => '',
            'motivo'  => 'Este registro pertenece a una sucursal que no tienes asignada.',
            'pagina'  => !$request->isAJAX(),
        ]));
    }

    /** "controlador/metodo" en minúsculas, sin el subdirectorio de instalación ni index.php. */
    private function ruta(IncomingRequest $request): string
    {
        $segmentos = array_values(array_filter(explode('/', strtolower(trim($request->getPath(), '/'))), 'strlen'));
        if (($segmentos[0] ?? '') === 'index.php') {
            array_shift($segmentos);
        }

        return ($segmentos[0] ?? '') . '/' . ($segmentos[1] ?? 'index');
    }
}
