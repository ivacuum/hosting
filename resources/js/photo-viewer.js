export default class PhotoViewer {
  bind() {
    document.addEventListener('load', (e) => this.handleImage(e.target), true)

    document
      .querySelectorAll('img')
      .forEach((el) => {
        if (el.complete && el.naturalWidth > 0) {
          this.handleImage(el)
        }
      })
  }

  handleImage(el) {
    if (el?.tagName !== 'IMG' || el.hidden || !el.currentSrc) {
      return
    }

    const url = new URL(el.currentSrc)

    if (url.host === 'life.ivacuum.org') {
      App.beacon.push({ event: 'PhotoViewed', slug: url.pathname })
    }
  }
}
