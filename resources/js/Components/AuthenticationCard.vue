<template>
   <div class="container">
    <div class="row justify-content-center my-5">
      <div class="col-sm-12 col-md-8 col-lg-5 my-4">
        <div class="mb-2 d-flex justify-content-center">
          <slot name="logo" />
        </div>

        <div class="card shadow-sm  p-3">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>
