// Shim kosong untuk require Node-only di dalam fungsi yang tidak pernah
// dipanggil di browser (jsonlint main(): fs/file/system). Tanpa ini Rollup
// menjadikannya external bare-specifier dan chunk gagal dimuat browser.
export default {};
