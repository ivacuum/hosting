<?php

namespace App\Domain\Life\Seeder;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Models\Tag;
use App\Domain\Life\Models\Trip;
use Illuminate\Database\Seeder;

class PhotoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedMoscow();
        $this->seedOsaka();
        $this->seedSuwon();
    }

    private function seedMoscow(): void
    {
        $trip = Trip::query()->where('slug', 'msk.2019.09.29')->sole();

        $factory = PhotoFactory::new()->withTrip($trip);

        $factory
            ->withSlug('msk.2019.09.29/IMG_1345.jpg')
            ->withTakenAt('2019-09-29 12:44:55')
            ->withPoint('55.779494', '37.585219')
            ->withAltitude(14392)
            ->withSpeed(0)
            ->withDirection(216)
            ->create();

        $factory
            ->withSlug('msk.2019.09.29/IMG_1346.jpg')
            ->withTakenAt('2019-09-29 13:00:04')
            ->withPoint('55.775575', '37.589417')
            ->withAltitude(15386)
            ->withSpeed(0)
            ->withDirection(63)
            ->create();

        $factory
            ->hidden()
            ->withSlug('msk.2019.09.29/IMG_1347.jpg')
            ->withTakenAt('2019-09-29 14:22:35')
            ->withPoint('55.762131', '37.622619')
            ->withAltitude(15463)
            ->withSpeed(0)
            ->withDirection(168)
            ->create();
    }

    private function seedOsaka(): void
    {
        $trip = Trip::query()->where('slug', 'osaka.2019.04.19')->sole();
        $screenshotTag = Tag::query()->where('title_en', 'screenshot')->sole();

        $factory = PhotoFactory::new()->withTrip($trip);

        $factory
            ->withSlug('osaka.2019.04.19/IMG_9018.jpg')
            ->withTakenAt('2019-04-20 08:46:53')
            ->withPoint('34.651286', '135.505372')
            ->withAltitude(1839)
            ->withSpeed(0)
            ->withDirection(135)
            ->create();

        $factory->withSlug('osaka.2019.04.19/IMG_9019.png')->withTag($screenshotTag)->create();
        $factory->withSlug('osaka.2019.04.19/IMG_9080.png')->withTag($screenshotTag)->create();
        $factory->withSlug('osaka.2019.04.19/IMG_9081.png')->withTag($screenshotTag)->create();
    }

    private function seedSuwon(): void
    {
        $trip = Trip::query()->where('slug', 'suwon.2019')->sole();
        $localWritingTag = Tag::query()->where('title_en', 'local writing')->sole();

        $factory = PhotoFactory::new()->withTrip($trip);

        $factory
            ->withSlug('suwon.2019/IMG_4277.jpg')
            ->withTakenAt('2019-07-12 19:03:59')
            ->withPoint('55.960361', '37.405936')
            ->withAltitude(15823)
            ->withSpeed(0)
            ->withDirection(177)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4278.jpg')
            ->withTakenAt('2019-07-12 20:17:24')
            ->withPoint('55.963958', '37.405353')
            ->withAltitude(18658)
            ->withSpeed(0)
            ->withDirection(125)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4283.jpg')
            ->withTakenAt('2019-07-13 11:15:43')
            ->withPoint('37.469156', '126.434647')
            ->withAltitude(869)
            ->withSpeed(0)
            ->withDirection(327)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4285.jpg')
            ->withTakenAt('2019-07-13 11:34:21')
            ->withPoint('37.469447', '126.432914')
            ->withAltitude(869)
            ->withSpeed(0)
            ->withDirection(24)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4287.jpg')
            ->withTakenAt('2019-07-13 11:35:11')
            ->withPoint('37.46965', '126.432975')
            ->withAltitude(869)
            ->withSpeed(0)
            ->withDirection(69)
            ->withTag($localWritingTag)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4288.jpg')
            ->withTakenAt('2019-07-13 11:36:04')
            ->withPoint('37.469667', '126.433494')
            ->withAltitude(872)
            ->withSpeed(0)
            ->withDirection(218)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4291.jpg')
            ->withTakenAt('2019-07-13 11:38:47')
            ->withPoint('37.471364', '126.432083')
            ->withAltitude(872)
            ->withSpeed(0)
            ->withDirection(271)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4293.jpg')
            ->withTakenAt('2019-07-13 11:38:56')
            ->withPoint('37.471364', '126.432083')
            ->withAltitude(872)
            ->withSpeed(0)
            ->withDirection(73)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4294.jpg')
            ->withTakenAt('2019-07-13 12:59:44')
            ->withPoint('37.249286', '127.020133')
            ->withAltitude(8248)
            ->withSpeed(0)
            ->withDirection(76)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4296.jpg')
            ->withTakenAt('2019-07-13 13:56:52')
            ->withPoint('37.286144', '127.027419')
            ->withAltitude(6695)
            ->withSpeed(5220)
            ->withDirection(152)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4298.jpg')
            ->withTakenAt('2019-07-13 14:03:00')
            ->withPoint('37.28655', '127.030931')
            ->withAltitude(7182)
            ->withSpeed(864)
            ->withDirection(212)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4299.jpg')
            ->withTakenAt('2019-07-13 14:03:05')
            ->withPoint('37.286489', '127.030931')
            ->withAltitude(7292)
            ->withSpeed(0)
            ->withDirection(67)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4304.jpg')
            ->withTakenAt('2019-07-13 15:37:25')
            ->withPoint('37.284428', '127.032067')
            ->withAltitude(6023)
            ->withSpeed(0)
            ->withDirection(133)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4329.jpg')
            ->withTakenAt('2019-07-14 16:02:38')
            ->withPoint('37.285358', '127.027772')
            ->withAltitude(5469)
            ->withSpeed(0)
            ->withDirection(44)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4330.jpg')
            ->withTakenAt('2019-07-14 16:05:01')
            ->withPoint('37.286694', '127.027169')
            ->withAltitude(6438)
            ->withSpeed(0)
            ->withDirection(345)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4332.jpg')
            ->withTakenAt('2019-07-14 16:05:20')
            ->withPoint('37.286675', '127.027108')
            ->withAltitude(6625)
            ->withSpeed(864)
            ->withDirection(79)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4333.jpg')
            ->withTakenAt('2019-07-14 16:07:05')
            ->withPoint('37.287086', '127.026742')
            ->withAltitude(7354)
            ->withSpeed(0)
            ->withDirection(129)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4336.jpg')
            ->withTakenAt('2019-07-14 16:07:15')
            ->withPoint('37.287103', '127.026794')
            ->withAltitude(7408)
            ->withSpeed(2448)
            ->withDirection(315)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4337.jpg')
            ->withTakenAt('2019-07-14 16:08:36')
            ->withPoint('37.287014', '127.02645')
            ->withAltitude(7043)
            ->withSpeed(0)
            ->withDirection(69)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4338.jpg')
            ->withTakenAt('2019-07-14 16:08:46')
            ->withPoint('37.287003', '127.02655')
            ->withAltitude(7236)
            ->withSpeed(0)
            ->withDirection(139)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4341.jpg')
            ->withTakenAt('2019-07-14 16:11:33')
            ->withPoint('37.287339', '127.025719')
            ->withAltitude(7429)
            ->withSpeed(0)
            ->withDirection(224)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4342.jpg')
            ->withTakenAt('2019-07-14 16:13:53')
            ->withPoint('37.287644', '127.025917')
            ->withAltitude(7581)
            ->withSpeed(0)
            ->withDirection(339)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4343.jpg')
            ->withTakenAt('2019-07-14 16:15:03')
            ->withPoint('37.287317', '127.025903')
            ->withAltitude(7440)
            ->withSpeed(0)
            ->withDirection(150)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4345.jpg')
            ->withTakenAt('2019-07-14 16:15:46')
            ->withPoint('37.287511', '127.026108')
            ->withAltitude(7289)
            ->withSpeed(720)
            ->withDirection(288)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4347.jpg')
            ->withTakenAt('2019-07-14 16:16:17')
            ->withPoint('37.287869', '127.026147')
            ->withAltitude(7301)
            ->withSpeed(0)
            ->withDirection(336)
            ->create();

        $factory
            ->withSlug('suwon.2019/IMG_4348.jpg')
            ->withTakenAt('2019-07-14 16:20:05')
            ->withPoint('37.288617', '127.024881')
            ->withAltitude(7861)
            ->withSpeed(864)
            ->withDirection(161)
            ->create();
    }
}
