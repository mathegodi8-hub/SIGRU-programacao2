<div class="col-md-6">
    <label class="form-label" for="cep">CEP</label>
    <div class="input-group">
        <input class="form-control" type="text" id="cep" name="cep" maxlength="9" inputmode="numeric" placeholder="00000-000" autocomplete="postal-code"
               value="{{ preg_replace('/^(\d{5})(\d{3})$/', '$1-$2', (string) old('cep', $registro->cep)) }}" data-url="{{ route('enderecos.bairro') }}">
        <button type="button" class="btn btn-outline-secondary" id="buscar-cep"><i class="ti ti-search"></i> Buscar</button>
    </div>
    <small class="text-muted small" id="cep-situacao" role="status">Preenche o bairro e o endereço pelo ViaCEP.</small>
</div>
<div class="col-md-6"><label class="form-label" for="id_bairro">Bairro</label>
    <select class="form-select" name="id_bairro" id="id_bairro" required>
        <option value="">Selecione...</option>
        @foreach ($bairros as $b)
            <option value="{{ $b->id_bairro }}" @selected(old('id_bairro', $registro->id_bairro) == $b->id_bairro)>{{ $b->descricao }} — {{ $b->cidade->descricao }}</option>
        @endforeach
    </select></div>
<div class="col-12"><label class="form-label" for="endereco">Endereço (rua e número)</label><input class="form-control" type="text" id="endereco" name="endereco" maxlength="100" value="{{ old('endereco', $registro->endereco) }}" required></div>

@push('scripts')
<script src="{{ asset('js/cep.js') }}"></script>
@endpush
