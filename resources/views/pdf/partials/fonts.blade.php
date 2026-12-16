@php $fp = fn ($f) => str_replace('\\', '/', storage_path('fonts/'.$f)); @endphp
@font-face { font-family: 'noto'; font-weight: normal; src: url('{{ $fp('NotoSansDevanagari-Regular.ttf') }}') format('truetype'); }
@font-face { font-family: 'noto'; font-weight: bold; src: url('{{ $fp('NotoSansDevanagari-Bold.ttf') }}') format('truetype'); }
body { font-family: 'DejaVu Sans', sans-serif; }
.hi { font-family: 'noto', 'DejaVu Sans', sans-serif; }
