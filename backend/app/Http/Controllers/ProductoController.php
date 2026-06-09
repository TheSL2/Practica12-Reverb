<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use App\Http\Requests\StoreProductoRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Events\StockBajoAlerta;

class ProductoController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $productos = Producto::with('categoria')
            ->buscar($request->query('busqueda'))
            ->deCategoria($request->query('categoria'))
            ->precioEntre($request->query('precio_min'), $request->query('precio_max'))
            ->ordenarPor($request->query('orden'))
            ->paginate(15);

        return response()->json($productos, 200);
    }

    public function toArray($request): array 
    {
        return [
            'id'          => $this->id,
            'nombre'      => $this->nombre,
            'precio'      => $this->precio,
            'stock'       => $this->stock,
            'imagen_url'  => $this->imagen ? asset('storage/' . $this->imagen) : null,
            'created_at'  => $this->created_at,
        ];
    }

    public function store(StoreProductoRequest $request)
    {
        $this->authorize('create', Producto::class);

        try {

            $data = [
                'nombre'       => $request->nombre,
                'descripcion'  => $request->descripcion ?? '',
                'precio'       => $request->precio,
                'stock'        => $request->stock,
                'categoria_id' => $request->categoria_id ?: null,
                'imagen_url'   => null
            ];

            if ($request->hasFile('imagen')) {
                $path = $request->file('imagen')->store('productos', 'public');
                $data['imagen_url'] = asset('storage/' . $path);
            }

            $producto = \App\Models\Producto::create($data);

            return response()->json($producto, 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al guardar el producto',
                'detalles' => $e->getMessage()
            ], 500);
        }
    }

    public function show(string $id)
    {
        $producto = Producto::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }
        return response()->json($producto, 200);
    }

    public function update(Request $request, string $id)
    {
        $producto = Producto::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }
        
        $this->authorize('update', $producto);
        
        $producto->update($request->all());

        if ($producto->stock <= 5) {
            broadcast(new StockBajoAlerta($producto, $producto->stock));
        }

        return response()->json($producto, 200);
    }

    public function destroy(string $id)
    {
        $producto = Producto::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $this->authorize('delete', $producto);
        $producto->delete();
        return response()->json(null, 204);
    }
}