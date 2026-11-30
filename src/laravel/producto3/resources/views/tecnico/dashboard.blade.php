@extends('layouts.app')

@section('content')
<div class="home-container">
    <div class="page-header">
        <div>
            <h1 class="hero-title">Mi <span>Agenda de Intervenciones</span></h1>
            <p class="hero-subtitle">Incidencias asignadas y actualización de estados.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            <ul style="list-style: none; margin: 0; padding: 0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="dashboard-card">
        <h3>Incidencias Asignadas</h3>
        @if($incidencias->isEmpty())
            <p class="text-empty">No tienes incidencias asignadas actualmente.</p>
        @else
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Localizador</th>
                            <th>Comunidad / Cliente</th>
                            <th>Especialidad</th>
                            <th>Fecha Servicio</th>
                            <th>Estado Actual</th>
                            <th>Avanzar Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($incidencias as $inc)
                            <tr>
                                <td class="table-code">{{ $inc->localizador ?? '#'.$inc->id }}</td>
                                <td>{{ $inc->comunidad->nombre ?? ($inc->cliente->nombre ?? 'Particular') }}</td>
                                <td>{{ $inc->especialidad->nombre_especialidad ?? '-' }}</td>
                                <td>{{ $inc->fecha_servicio }}</td>
                                <td><strong>{{ $inc->estado }}</strong></td>
                                <td>
                                    @if(in_array($inc->estado, ['Asignada', 'En curso']))
                                        <form action="{{ route('tecnico.incidencias.estado') }}" method="POST" style="display: flex; gap: 8px;">
                                            @csrf
                                            <input type="hidden" name="incidencia_id" value="{{ $inc->id }}">
                                            <select name="nuevo_estado" class="form-control" style="padding: 6px 10px;">
                                                @if($inc->estado === 'Asignada')
                                                    <option value="En curso">En curso</option>
                                                @endif
                                                <option value="Finalizada">Finalizada</option>
                                            </select>
                                            <button type="submit" class="btn-orange" style="padding: 6px 12px; font-size: 0.85rem;">Guardar</button>
                                        </form>
                                    @else
                                        <span class="table-subtext">Cerrada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection