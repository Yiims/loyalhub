@props(['background' => null, 'class' => ''])

<div {{ $attributes->merge(['class' => 'reusable-banner '.$class]) }}>
  <div class="banner-cover" style="background-image: url('{{ $background ?? asset('images/default_rewards_banner.jpg') }}');">
    <div class="banner-overlay">
      {{-- slot - the page supplies the content so the component stays generic --}}
      <div class="banner-slot">
        {{ $slot }}
      </div>

      {{-- optional top-right area for actions (logout, buttons) --}}
      <div class="banner-actions">
        {{ $actions ?? '' }}
      </div>
    </div>
  </div>
</div>
