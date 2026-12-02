@if (session('success'))
    <div class="alert alert-success" role="status"><i class="ti ti-check"></i> {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger" role="alert"><i class="ti ti-alert-circle"></i> {{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <i class="ti ti-alert-circle"></i>
        <div>
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    </div>
@endif
@if (session('senha_temporaria'))
    <div class="alert alert-warning" role="status">
        <i class="ti ti-key"></i>
        <div>
            Login <strong>{{ session('senha_temporaria')['login'] }}</strong> ·
            senha temporária <code class="senha">{{ session('senha_temporaria')['senha'] }}</code><br>
            Anote agora: ela não será mostrada de novo e precisa ser trocada no primeiro acesso.
        </div>
    </div>
@endif
