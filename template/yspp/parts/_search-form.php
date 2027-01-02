<?php
# @Author: Waris Agung Widodo <user>
# @Date:   2018-01-25T10:31:54+07:00
# @Email:  ido.alit@gmail.com
# @Filename: _search-form.php
# @Last modified by:   user
# @Last modified time: 2018-01-26T16:53:56+07:00

if ($opac->invalid_token) {
    //die($opac->error('invalid CSRF token'));
}
?>

<div class="search" @keydown.esc.prevent="closeSearch" @focusout="leaveSearch" id="search-wraper" xmlns:v-bind="http://www.w3.org/1999/xhtml">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card border-0 shadow">
                    <div class="card-body">
                        <form class="ys-search" role="search" action="index.php" method="get" @submit.prevent="searchSubmit">
                            <input type="hidden" name="search" value="search">
                            <input ref="keywords" aria-label="Cari buku" :aria-expanded="String(show)" aria-controls="advanced-wraper" v-model.trim="keywords"
                                   @focus="searchOnFocus" @click="searchOnFocus" @keydown.down.prevent="openFilters" type="text" id="search-input"
                                   name="keywords" class="input-transparent w-100" autocomplete="off"
                                   placeholder="Cari buku…"/>
                            <button type="submit" class="btn btn-primary">Cari</button>
                        </form>
                    </div>
                </div>
                <div v-show="show" v-cloak class="advanced-wraper shadow" id="advanced-wraper"
                     role="group" aria-label="Pilihan pencarian">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <strong>Cari berdasarkan</strong>
                            <button type="button" class="btn btn-outline-primary" @click="closeSearch">Tutup</button>
                        </div>
                        <div class="d-flex flex-wrap">
                            <button v-for="(label, field) in fields" :key="field" type="button"
                                    @click="searchOnClick(field)" class="btn btn-outline-primary mr-2 mb-2">{{label}}</button>
                            <button type="button" class="btn btn-outline-primary mb-2" data-toggle="modal" data-target="#adv-modal">Pencarian lanjutan</button>
                        </div>
                        <p v-if="lastKeywords.length > 0" class="label mt-4"><?= __('Last search:');?></p>
                        <a :href="searchUrl(tmpObj[k].searchBy, tmpObj[k].text)"
                           class="flex items-center justify-between py-1 text-decoration-none text-grey-darkest hover:text-blue"
                           v-for="k in lastKeywords" :key="k"><span><i
                                        class="far fa-clock text-grey-dark mr-2"></i><span class="italic text-sm">{{tmpObj[k].text}}</span></span><i
                                    class="fas fa-angle-right text-grey-dark"></i></a>
                    </div>

            </div>
        </div>
    </div>
</div>
