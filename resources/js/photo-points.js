/** @namespace App.map.ym.ObjectManager */

export default class PhotoPoints {
  static coneIcons = new Map()

  static createManager(options = {}) {
    const manager = new App.map.ym.ObjectManager({
      clusterize: 1,
      gridSize: 64,
      // Ближе этого масштаба видна каждая фотка со своим конусом обзора
      maxZoom: 15,
      ...options,
    })

    manager.objects.options.set('preset', 'islands#nightCircleDotIcon')
    manager.clusters.options.set('preset', 'islands#nightClusterIcons')

    return manager
  }

  static fetch(url) {
    return fetch(url, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })
      .then(response => response.json())
      .then(json => this.toFeatureCollection(json))
  }

  /**
   * Разворачивает компактный ответ сервера в GeoJSON для ObjectManager
   */
  static toFeatureCollection({ groups, points }) {
    const groupsHtml = groups.map(([url, caption, thumbnailFolder]) => ({
      url: this.escape(url),
      caption: this.escape(caption),
      thumbnailFolder: this.escape(thumbnailFolder),
    }))

    return {
      type: 'FeatureCollection',
      features: points.map(([lat, lon, groupIndex, filename, direction], id) => {
        const group = groupsHtml[groupIndex]
        const file = this.escape(filename)

        return {
          type: 'Feature',
          id,
          geometry: {
            type: 'Point',
            coordinates: [lat, lon],
          },
          properties: {
            balloonContent: `<div><a href="${group.url}#${file}">${group.caption}<br><img class="mt-1 image-200 object-cover rounded" src="${group.thumbnailFolder}/${file}" alt=""></a></div><div class="mt-1">${lat}, ${lon}</div>`,
            clusterCaption: file,
          },
          ...(direction === null ? {} : { options: this.coneIconOptions(direction) }),
        }
      }),
    }
  }

  /**
   * Точка с конусом обзора в ту сторону, куда смотрела камера
   */
  static coneIconOptions(direction) {
    if (!this.coneIcons.has(direction)) {
      const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"><path transform="rotate(${direction} 20 20)" d="M20 20L9.25 3.13A20 20 0 0 1 30.75 3.13Z" fill="#0e4779" fill-opacity=".4"/><circle cx="20" cy="20" r="6" fill="#fff" stroke="#0e4779" stroke-width="3"/></svg>`

      this.coneIcons.set(direction, `data:image/svg+xml,${encodeURIComponent(svg)}`)
    }

    return {
      iconLayout: 'default#image',
      iconImageHref: this.coneIcons.get(direction),
      iconImageSize: [40, 40],
      iconImageOffset: [-20, -20],
    }
  }

  static escape(text) {
    return text
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll('\'', '&#039;')
  }
}
