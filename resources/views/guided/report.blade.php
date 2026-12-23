@php $steps = \App\Support\GuidedTest::STEPS; $photo = \App\Support\GuidedTest::usesPhoto($session); @endphp
<x-guided-layout title="Satu pertanyaan terakhir">
    <form method="POST" action="{{ route('guided.report', $exam->guided_token) }}" class="card mx-auto max-w-2xl">
        @csrf
        <div class="border-b border-line px-6 py-6">
            <h1 class="font-serif text-2xl font-semibold">Satu pertanyaan terakhir</h1>
            <p class="mt-2 text-muted">Pengujian selesai dan kamera sudah mati. Gerakan mana yang benar-benar Anda lakukan saat panel hijau? Jawab apa adanya. Kalau dijawab Tidak, gerakan itu hanya tidak ikut dihitung, dan keikutsertaan Anda tetap sah.</p>
        </div>
        <ul class="divide-y divide-line px-6">
            @foreach (\App\Support\GuidedTest::gestureKeys() as $key)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div>
                        <span id="done-{{ $key }}" class="font-medium">{{ $key === 'two_faces' && $photo ? 'Mengangkat foto di HP' : $steps[$key]['label'] }}</span>
                        <x-input-error :messages="$errors->get('done.'.$key)" />
                    </div>
                    <div class="flex gap-2" role="radiogroup" aria-labelledby="done-{{ $key }}">
                        @foreach (['1' => 'Ya', '0' => 'Tidak'] as $value => $text)
                            <label class="choice min-w-20 py-2 text-center font-medium">
                                <input type="radio" name="done[{{ $key }}]" value="{{ $value }}" class="sr-only" required @checked(old('done.'.$key) === (string) $value)>{{ $text }}
                            </label>
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="border-t border-line px-6 py-5"><button class="btn btn-primary w-full py-2.5">Selesai</button></div>
    </form>
</x-guided-layout>
