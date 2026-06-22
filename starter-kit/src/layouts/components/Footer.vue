<template>
  <div class="h-100 d-flex align-center justify-space-between text-medium-emphasis">
    <!-- 👉 Footer: left content -->
    <span class="d-flex align-center">
      &copy;
      {{ new Date().getFullYear() }}
      <span class="ms-1">DOLE Caraga CPReM. All rights reserved.</span>
    </span>
    <!-- 👉 Footer: right content -->
    <span class="d-md-flex gap-x-4 text-primary d-none">
      <a href="/privacy" target="_self">Privacy Policy</a>
      <a href="/support" target="_self">Support</a>
    </span>
  </div>
</template>