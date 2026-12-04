@include('siged.sidebar',['items'=>$menu ?? \App\Menu::user(auth()->user())])
<div id="ieducar-quick-search" hidden><quick-search></quick-search></div>
