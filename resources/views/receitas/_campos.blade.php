<div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="nome">Nome</label><input class="form-control" type="text" id="nome" name="nome" maxlength="50" value="{{ old('nome', $receita->nome) }}" required></div>
    <div class="col-md-6"><label class="form-label" for="rendimento">Rendimento (porções)</label><input class="form-control" type="number" id="rendimento" name="rendimento" min="0.01" step="0.01" value="{{ old('rendimento', $receita->rendimento) }}" required></div>
    <div class="col-12"><label class="form-label" for="preparo">Modo de preparo</label><textarea class="form-control" id="preparo" name="preparo" rows="4" maxlength="2000" required>{{ old('preparo', $receita->preparo) }}</textarea></div>
</div>
