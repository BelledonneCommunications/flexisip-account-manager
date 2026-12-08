@if (session('success'))
    <div class="card success">
        <ul>
            <li>
                <p>{{ session('success') }}</p>
            </li>
        </ul>
    </div>
@endif

@if (session('error'))
    <div class="card danger">
        <ul>
            <li>
                <p>{{ session('error') }}</p>
            </li>
        </ul>
    </div>
@endif
